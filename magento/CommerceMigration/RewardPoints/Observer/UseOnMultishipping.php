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
 * Reward points ticked or unticked on the billing step of an order to several addresses.
 *
 * Only that step sends the field, so other checkouts keep what they set through their own calls.
 */
class UseOnMultishipping implements ObserverInterface
{
    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $quote = $observer->getEvent()->getPayment()->getQuote();
        if (!$quote->getIsMultiShipping()) {
            return;
        }

        $input = $observer->getEvent()->getInput();
        $additional = (array) $input->getData('additional_data');
        $value = $input->getData('use_reward_points') ?? $additional['use_reward_points'] ?? null;
        if ($value === null) {
            return;
        }

        $quote->setData('use_reward_points', (int) (bool) $value);
    }
}
