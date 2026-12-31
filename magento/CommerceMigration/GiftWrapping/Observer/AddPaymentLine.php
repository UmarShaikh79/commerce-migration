<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Payment methods that list the lines, such as PayPal, get the wrapping as one more.
 */
class AddPaymentLine implements ObserverInterface
{
    /**
     * Listens to payment_cart_collect_items_and_amounts.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $cart = $observer->getEvent()->getCart();
        $source = $cart->getSalesModel();
        $sum = (float) $source->getDataUsingMethod('gw_base_price')
            + (float) $source->getDataUsingMethod('gw_items_base_price')
            + (float) $source->getDataUsingMethod('gw_card_base_price');
        if ($sum > 0) {
            $cart->addCustomItem((string) __('Gift Wrapping'), 1, $sum);
        }
    }
}
