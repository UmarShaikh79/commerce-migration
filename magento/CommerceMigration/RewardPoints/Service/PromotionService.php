<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Service;

use CommerceMigration\RewardPoints\Data\Change;
use CommerceMigration\RewardPoints\Model\ResourceModel\Points;
use Magento\Sales\Model\Order;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Points given by cart price rules.
 */
class PromotionService
{
    /** @var Points */
    private Points $resource;

    /** @var AwardService */
    private AwardService $awards;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param Points $resource
     * @param AwardService $awards
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(Points $resource, AwardService $awards, StoreManagerInterface $storeManager)
    {
        $this->resource = $resource;
        $this->awards = $awards;
        $this->storeManager = $storeManager;
    }

    /**
     * Award the promotion service.
     *
     * @param Order $order
     * @return void
     */
    public function award(Order $order): void
    {
        $points = 0;
        foreach (array_unique(array_filter(explode(',', (string) $order->getAppliedRuleIds()))) as $ruleId) {
            $points += $this->resource->rulePoints((int) $ruleId);
        }

        if ($points === 0) {
            return;
        }

        if ($order->getCustomerIsGuest()) {
            return;
        }

        $websiteId = (int) $this->storeManager->getStore($order->getStoreId())->getWebsiteId();
        $added = $this->awards->award((int) $order->getCustomerId(), $websiteId, new Change(
            $points,
            PointsService::PROMOTION,
            (string) __('Order #%1', $order->getIncrementId()),
            (int) $order->getEntityId(),
            0.0,
            (string) $order->getIncrementId()
        ));
        if ($added > 0) {
            $comment = (string) __('Customer earned promotion extra %1 points.', $added);
            $order->addCommentToStatusHistory($comment)->save();
        }
    }
}
