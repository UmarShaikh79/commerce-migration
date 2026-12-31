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
 * The quote address holds the amounts; the order needs them.
 */
class CopyAmountToOrder implements ObserverInterface
{
    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $event = $observer->getEvent();
        $address = $event->getData('address');
        if ($address === null) {
            $quote = $event->getData('quote');
            $address = $quote->isVirtual() ? $quote->getBillingAddress() : $quote->getShippingAddress();
        }

        $order = $event->getData('order');
        foreach (['customer_balance_amount', 'base_customer_balance_amount'] as $field) {
            $order->setData($field, $address->getData($field));
        }
    }
}
