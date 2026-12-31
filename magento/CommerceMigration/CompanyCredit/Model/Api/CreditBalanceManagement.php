<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Model\Api;

use CommerceMigration\CompanyCredit\Api\CreditBalanceManagementInterface;
use CommerceMigration\CompanyCredit\Data\Operation;
use CommerceMigration\CompanyCredit\Model\ResourceModel\Credit;
use CommerceMigration\CompanyCredit\Service\CreditService;
use Magento\Framework\Exception\InputException;

/**
 * Balance operations from integrations.
 */
class CreditBalanceManagement implements CreditBalanceManagementInterface
{
    private const INCREASE = [
        CreditService::REFUND, CreditService::REVERT, CreditService::REIMBURSE, CreditService::UPDATE,
    ];

    private const DECREASE = [CreditService::PURCHASE, CreditService::REIMBURSE, CreditService::UPDATE];

    /** @var Credit */
    private Credit $resource;

    /** @var CreditService */
    private CreditService $credits;

    /**
     * Constructor.
     *
     * @param Credit $resource
     * @param CreditService $credits
     */
    public function __construct(
        Credit $resource,
        CreditService $credits
    ) {
        $this->resource = $resource;
        $this->credits = $credits;
    }

    /**
     * @inheritdoc
     */
    public function increase(
        $creditId,
        $value,
        $currency,
        $operationType,
        $comment = '',
        \CommerceMigration\CompanyCredit\Api\Data\CreditBalanceOptionsInterface $options = null
    ) {
        $this->change($creditId, (float) $value, $value, $currency, $operationType, self::INCREASE, $comment, $options);

        return true;
    }

    /**
     * @inheritdoc
     */
    public function decrease(
        $creditId,
        $value,
        $currency,
        $operationType,
        $comment = '',
        \CommerceMigration\CompanyCredit\Api\Data\CreditBalanceOptionsInterface $options = null
    ) {
        $amount = -(float) $value;
        $this->change($creditId, $amount, $value, $currency, $operationType, self::DECREASE, $comment, $options);

        return true;
    }

    /**
     * Check the request and apply it.
     *
     * @param int $creditId
     * @param float $signed
     * @param float $value
     * @param string $currency
     * @param int $type
     * @param int[] $allowed
     * @param string $comment
     * @param \CommerceMigration\CompanyCredit\Api\Data\CreditBalanceOptionsInterface|null $options
     * @return void
     * @throws InputException
     */
    private function change($creditId, $signed, $value, $currency, $type, array $allowed, $comment, $options): void
    {
        $account = $this->resource->account((int) $creditId);
        if ($account === []) {
            throw new InputException(__('Cannot process the request. Please check the operation type and try again.'));
        }

        if ((float) $value < 0) {
            throw new InputException(__('Cannot process the request. Please check the operation type and try again.'));
        }

        if (!in_array((int) $type, $allowed, true)) {
            throw new InputException(__('Cannot process the request. Please check the operation type and try again.'));
        }

        $note = (string) $comment === '' ? [] : ['custom' => (string) $comment];
        if ($options) {
            if ($options->getOrderIncrement()) {
                $note['system'] = ['order' => $options->getOrderIncrement()];
            }
        }

        $reference = $options ? ($options->getPurchaseOrder() ?: $options->getCustomReferenceNumber()) : null;
        $operation = new Operation(
            $signed,
            (int) $type,
            (string) $currency,
            $note,
            $reference,
            (string) ($options ? $options->getCurrencyDisplay() : '')
        );
        // As in Commerce, an integration is not held to the limit.
        $this->credits->apply((int) $account['company_id'], $operation, false);
    }
}
