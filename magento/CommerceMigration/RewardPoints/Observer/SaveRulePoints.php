<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Observer;

use CommerceMigration\RewardPoints\Model\ResourceModel\Points;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Saves the points a cart price rule gives.
 */
class SaveRulePoints implements ObserverInterface
{
    /** @var Points */
    private Points $resource;

    /**
     * Constructor.
     *
     * @param Points $resource
     */
    public function __construct(Points $resource)
    {
        $this->resource = $resource;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $rule = $observer->getEvent()->getData('rule');
        if ($rule->getData('reward_points_delta') === null) {
            return;
        }

        $this->resource->saveRulePoints((int) $rule->getId(), (int) $rule->getData('reward_points_delta'));
    }
}
