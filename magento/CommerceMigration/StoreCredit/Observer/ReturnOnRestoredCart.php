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
 * A payment that was given up brings the cart back, and the store credit with it.
 */
class ReturnOnRestoredCart implements ObserverInterface
{
    /** @var RedemptionService */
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
        // A canceled order has already given the credit back.
        if (!$order) {
            return;
        }

        if ($order->isCanceled()) {
            return;
        }

        $amount = round((float) $order->getData('base_customer_balance_amount')
            - (float) $order->getData('base_customer_balance_invoiced'), 4);
        if ($amount <= 0) {
            return;
        }

        $info = (string) __('Order #%1 was not paid', $order->getIncrementId());
        $this->redemption->giveBack($order, $amount, BalanceService::REVERTED, $info);

        // The order no longer holds the credit, so canceling it later returns nothing twice.
        foreach (['base_customer_balance_amount', 'customer_balance_amount'] as $field) {
            $invoiced = str_replace('_amount', '_invoiced', $field);
            $order->setData($field, (float) $order->getData($invoiced));
            $order->getResource()->saveAttribute($order, $field);
        }
    }
}
