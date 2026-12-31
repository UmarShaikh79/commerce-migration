<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Service;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Api\Data\CompanyInterface;
use CommerceMigration\CompanyCredit\Data\Operation;
use CommerceMigration\CompanyCredit\Exception\CreditException;
use CommerceMigration\CompanyCredit\Model\ResourceModel\Credit as CreditResource;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Model\Order;

/**
 * What an order on account takes from the credit, and gives back.
 */
class OrderCreditService
{
    private const COMPANY = 'company_id';

    private const PENDING = 0;

    private const APPROVED = 1;

    private const REJECTED = 2;

    private const BLOCKED = 3;

    /** @var CompanyResolver */
    private CompanyResolver $resolver;

    /** @var CreditService */
    private CreditService $credits;

    /** @var CreditResource */
    private CreditResource $resource;

    /** @var CompanyRepositoryInterface */
    private CompanyRepositoryInterface $companies;

    /**
     * Constructor.
     *
     * @param CompanyResolver $resolver
     * @param CreditService $credits
     * @param CreditResource $resource
     * @param CompanyRepositoryInterface $companies
     */
    public function __construct(
        CompanyResolver $resolver,
        CreditService $credits,
        CreditResource $resource,
        CompanyRepositoryInterface $companies
    ) {
        $this->resolver = $resolver;
        $this->credits = $credits;
        $this->resource = $resource;
        $this->companies = $companies;
    }

    /**
     * Charge a new order to the company of the customer.
     *
     * @param Order $order
     * @return void
     * @throws CreditException
     */
    public function take(Order $order): void
    {
        $companyId = $this->resolver->payer((int) $order->getCustomerId());
        if ($companyId === 0) {
            throw new CreditException(__('You cannot pay on account.'));
        }

        if ($this->credits->get($companyId)->getId() === 0) {
            throw new CreditException(__('The requested Payment Method is not available.'));
        }

        $order->getPayment()->setAdditionalInformation(
            'company_name',
            (string) $this->companies->get($companyId)->getCompanyName()
        );
        $this->apply($companyId, $order, -(float) $order->getBaseGrandTotal(), CreditService::PURCHASE);
    }

    /**
     * Return what was not invoiced of a canceled order, unless the company is no longer one that can be credited.
     *
     * @param Order $order
     * @return bool|null Returned, not returned, or null when the company no longer exists.
     * @throws CreditException
     */
    public function cancel(Order $order): ?bool
    {
        $companyId = $this->companyOf($order);
        $company = $this->company($companyId);
        if ($company === null) {
            return null;
        }

        if (in_array((int) $company->getStatus(), [self::PENDING, self::REJECTED], true)) {
            return false;
        }

        $amount = round((float) $order->getBaseGrandTotal() - (float) $order->getBaseTotalInvoiced(), 4);
        if ($amount > 0) {
            $this->apply($companyId, $order, $amount, CreditService::REVERT);
        }

        return true;
    }

    /**
     * Credit a refund back to the company.
     *
     * @param Order $order
     * @param float $amount
     * @param string $comment Comment of the credit memo.
     * @return void
     * @throws CreditException
     */
    public function refund(Order $order, float $amount, string $comment = ''): void
    {
        $companyId = $this->companyOf($order);
        $company = $this->company($companyId);
        if ($company === null) {
            throw new CreditException(__(
                'We can\'t save the credit memo because the company associated with this customer does not exist.'
            ));
        }

        if (!in_array((int) $company->getStatus(), [self::APPROVED, self::BLOCKED], true)) {
            throw new CreditException(__(
                'We can\'t save the credit memo because the company associated with customer is not active.'
            ));
        }

        if ($amount > 0) {
            $this->apply($companyId, $order, $amount, CreditService::REFUND, $comment);
        }
    }

    /**
     * Undo the charge of an order that could not be placed.
     *
     * @param Order $order
     * @return void
     * @throws CreditException
     */
    public function revert(Order $order): void
    {
        $companyId = $this->companyOf($order);
        if ($companyId === 0) {
            return;
        }

        $this->apply($companyId, $order, (float) $order->getBaseGrandTotal(), CreditService::REVERT);
    }

    /**
     * The company an order was charged to: on the order, or for older orders in the credit history.
     *
     * @param Order $order
     * @return int
     */
    private function companyOf(Order $order): int
    {
        $companyId = (int) $order->getPayment()->getAdditionalInformation(self::COMPANY);

        return $companyId !== 0 ? $companyId : $this->resource->companyOfOrder((string) $order->getIncrementId());
    }

    /**
     * The company, or null.
     *
     * @param int $companyId
     * @return CompanyInterface|null
     */
    private function company(int $companyId): ?CompanyInterface
    {
        if ($companyId === 0) {
            return null;
        }

        try {
            return $this->companies->get($companyId);
        } catch (NoSuchEntityException $exception) {
            return null;
        }
    }

    /**
     * Change the balance for an order.
     *
     * @param int $companyId
     * @param Order $order
     * @param float $amount
     * @param int $type
     * @param string $comment
     * @return void
     * @throws CreditException
     */
    private function apply(int $companyId, Order $order, float $amount, int $type, string $comment = ''): void
    {
        $order->getPayment()->setAdditionalInformation(self::COMPANY, $companyId);
        $note = $comment === '' ? [] : ['custom' => $comment];
        $note['system'] = ['order' => (string) $order->getIncrementId()];
        $this->credits->apply($companyId, new Operation(
            $amount,
            $type,
            (string) $order->getBaseCurrencyCode(),
            $note,
            $type === CreditService::PURCHASE ? ($order->getPayment()->getPoNumber() ?: null) : null,
            (string) $order->getOrderCurrencyCode()
        ));
    }
}
