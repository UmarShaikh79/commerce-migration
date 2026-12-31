<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Observer;

use CommerceMigration\CompanyCredit\Exception\CreditException;
use CommerceMigration\CompanyCredit\Service\AdjustmentService;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Message\ManagerInterface;

/**
 * Saves the Company Credit part of the company form.
 */
class SaveFromCompanyForm implements ObserverInterface
{
    /** @var AdjustmentService */
    private AdjustmentService $adjustments;

    /** @var AuthorizationInterface */
    private AuthorizationInterface $authorization;

    /** @var ManagerInterface */
    private ManagerInterface $messages;

    /**
     * Constructor.
     *
     * @param AdjustmentService $adjustments
     * @param AuthorizationInterface $authorization
     * @param ManagerInterface $messages
     */
    public function __construct(
        AdjustmentService $adjustments,
        AuthorizationInterface $authorization,
        ManagerInterface $messages
    ) {
        $this->adjustments = $adjustments;
        $this->authorization = $authorization;
        $this->messages = $messages;
    }

    /**
     * Execute.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $credit = $observer->getEvent()->getData('request')->getParam('company_credit');
        if (!is_array($credit)) {
            return;
        }

        if (!$this->authorization->isAllowed('CommerceMigration_CompanyCredit::manage')) {
            return;
        }

        try {
            $this->adjustments->limit(
                (int) $observer->getEvent()->getData('company_id'),
                trim((string) ($credit['credit_limit'] ?? '')),
                filter_var($credit['exceed_limit'] ?? false, FILTER_VALIDATE_BOOLEAN),
                trim((string) ($credit['credit_comment'] ?? '')),
                (string) ($credit['currency_code'] ?? ''),
                (string) ($credit['currency_rate'] ?? '')
            );
        } catch (CreditException $exception) {
            $this->messages->addErrorMessage($exception->getMessage());
        }
    }
}
