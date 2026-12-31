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
 * Payment services that are sent the lines of an order need the gift card as a discount.
 */
class PaymentCartDiscount implements ObserverInterface
{
    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $cart = $observer->getEvent()->getData('cart');
        $amount = abs((float) $cart->getSalesModel()->getDataUsingMethod('base_gift_cards_amount'));
        if ($amount > 0) {
            $cart->addDiscount($amount);
        }
    }
}
