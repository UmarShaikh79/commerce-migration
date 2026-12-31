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
 * A guest cart merged into the customer cart keeps the choice to use points.
 */
class KeepUsageOnMerge implements ObserverInterface
{
    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        if (!$observer->getEvent()->getData('source')->getData('use_reward_points')) {
            return;
        }

        $observer->getEvent()->getData('quote')->setData('use_reward_points', 1);
    }
}
