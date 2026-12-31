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
 * Takes the choice from the admin order screen.
 */
class UseOnAdminOrder implements ObserverInterface
{
    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $request = (array) $observer->getEvent()->getData('request');
        if (!isset($request['payment']['use_reward_points'])) {
            return;
        }

        $quote = $observer->getEvent()->getData('order_create_model')->getQuote();
        $quote->setData('use_reward_points', (int) (bool) $request['payment']['use_reward_points']);
        $quote->setTotalsCollectedFlag(false)->collectTotals();
    }
}
