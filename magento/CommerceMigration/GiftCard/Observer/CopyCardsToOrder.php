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
 * Puts the gift cards of the cart on the order. A fieldset cannot: Magento keeps only the order's own API fields.
 */
class CopyCardsToOrder implements ObserverInterface
{
    private const FIELDS = ['gift_cards', 'gift_cards_amount', 'base_gift_cards_amount'];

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
        foreach (self::FIELDS as $field) {
            $order->setData($field, $address->getData($field));
        }
    }
}
