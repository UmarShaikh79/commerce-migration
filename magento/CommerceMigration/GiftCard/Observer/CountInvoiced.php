<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Notes on the order how much of the gift card payment is invoiced.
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
        foreach (['base_gift_cards_', 'gift_cards_'] as $prefix) {
            $invoiced = (float) $order->getData($prefix . 'invoiced');
            $order->setData($prefix . 'invoiced', $invoiced + (float) $invoice->getData($prefix . 'amount'));
        }
    }
}
