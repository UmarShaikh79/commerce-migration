<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Observer;

use CommerceMigration\StoreCredit\Exception\BalanceException;
use CommerceMigration\StoreCredit\Service\AdjustmentService;
use CommerceMigration\StoreCredit\Service\BalanceMailer;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Message\ManagerInterface;

/**
 * The balance change typed on the Store Credit tab, saved together with the customer.
 */
class SaveCustomerCredit implements ObserverInterface
{
    public const RESOURCE = 'CommerceMigration_StoreCredit::manage';

    /** @var AdjustmentService */
    private AdjustmentService $adjustment;

    /** @var BalanceMailer */
    private BalanceMailer $mailer;

    /** @var AuthorizationInterface */
    private AuthorizationInterface $authorization;

    /** @var ManagerInterface */
    private ManagerInterface $messages;

    /**
     * Constructor.
     *
     * @param AdjustmentService $adjustment
     * @param BalanceMailer $mailer
     * @param AuthorizationInterface $authorization
     * @param ManagerInterface $messages
     */
    public function __construct(
        AdjustmentService $adjustment,
        BalanceMailer $mailer,
        AuthorizationInterface $authorization,
        ManagerInterface $messages
    ) {
        $this->adjustment = $adjustment;
        $this->mailer = $mailer;
        $this->authorization = $authorization;
        $this->messages = $messages;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $input = (array) $observer->getEvent()->getData('request')->getPost('customerbalance');
        $amount = trim((string) ($input['amount_delta'] ?? ''));
        if ($amount === '') {
            return;
        }

        if (!$this->authorization->isAllowed(self::RESOURCE)) {
            return;
        }

        $customer = $observer->getEvent()->getData('customer');
        $email = (string) $customer->getEmail();
        $websiteId = (int) ($input['website_id'] ?? $customer->getWebsiteId());
        try {
            $this->adjustment->adjust($email, $websiteId, $amount, trim((string) ($input['comment'] ?? '')));
        } catch (BalanceException $exception) {
            $this->messages->addErrorMessage($exception->getMessage());

            return;
        }

        if (empty($input['notify_by_email'])) {
            return;
        }

        if ($this->mailer->send($email, $websiteId)) {
            return;
        }

        $this->messages->addWarningMessage(__('The customer could not be emailed.'));
    }
}
