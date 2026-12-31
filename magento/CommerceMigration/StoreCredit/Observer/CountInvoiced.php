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

/**
 * Keeps how much of the order's store credit is invoiced.
 */
class CountInvoiced implements ObserverInterface
{
    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $invoice = $observer->getEvent()->getData('invoice');
        $order = $invoice->getOrder();
        foreach (['base_customer_balance_', 'customer_balance_'] as $prefix) {
            $invoiced = (float) $order->getData($prefix . 'invoiced');
            $order->setData($prefix . 'invoiced', $invoiced + (float) $invoice->getData($prefix . 'amount'));
        }
    }
}
