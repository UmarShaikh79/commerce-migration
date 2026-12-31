<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order;

/**
 * An order that store credit paid in full has no money paid on it, yet it can still be refunded.
 */
class AllowStoreCreditRefund implements ObserverInterface
{
    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getData('order');
        if ($order->canUnhold()) {
            return;
        }

        if ($order->isCanceled()) {
            return;
        }

        if ($order->getState() === Order::STATE_CLOSED) {
            return;
        }

        $left = (float) $order->getData('customer_balance_invoiced')
            - (float) $order->getData('customer_balance_refunded');
        if ($left < 0.0001) {
            return;
        }

        $order->setData('forced_can_creditmemo', true);
    }
}
