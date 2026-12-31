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
        foreach (['reward_currency_amount', 'base_reward_currency_amount', 'reward_points_balance'] as $field) {
            $order->setData($field, $address->getData($field));
        }
    }
}
