<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Observer;

use CommerceMigration\StoreCredit\Service\BalanceService;
use CommerceMigration\StoreCredit\Service\RedemptionService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Cancelling returns the credit that was not invoiced.
 */
class ReturnOnCancel implements ObserverInterface
{
    /** @var \CommerceMigration\StoreCredit\Service\RedemptionService */
    private RedemptionService $redemption;

    /**
     * Constructor.
     *
     * @param RedemptionService $redemption
     */
    public function __construct(RedemptionService $redemption)
    {
        $this->redemption = $redemption;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getData('order');
        $base = (float) $order->getData('base_customer_balance_amount')
            - (float) $order->getData('base_customer_balance_invoiced');
        $info = (string) __('Order #%1 canceled', $order->getIncrementId());
        $this->redemption->giveBack($order, round($base, 4), BalanceService::REVERTED, $info);
    }
}
