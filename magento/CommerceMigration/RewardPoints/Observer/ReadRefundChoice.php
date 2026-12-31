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
 * Reads what the admin chose about returning spent points on the credit memo screen.
 */
class ReadRefundChoice implements ObserverInterface
{
    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $input = (array) $observer->getEvent()->getData('input');
        if (!array_key_exists('refund_reward_points', $input)) {
            return;
        }

        // The box is not sent when it is unticked, the number always is.
        $points = empty($input['refund_reward_points_enable']) ? 0 : max(0, (int) $input['refund_reward_points']);
        $observer->getEvent()->getData('creditmemo')->setData('commerce_refund_points', $points);
    }
}
