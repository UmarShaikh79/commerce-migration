<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Tells PayPal and others that the cart total is lower by the reward points.
 */
class PaymentCartDiscount implements ObserverInterface
{
    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $cart = $observer->getEvent()->getData('cart');
        $amount = abs((float) $cart->getSalesModel()->getDataUsingMethod('base_reward_currency_amount'));
        if ($amount > 0) {
            $cart->addDiscount($amount);
        }
    }
}
