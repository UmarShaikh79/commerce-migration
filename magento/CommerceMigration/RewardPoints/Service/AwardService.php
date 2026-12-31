<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Service;

use CommerceMigration\RewardPoints\Data\Change;
use CommerceMigration\RewardPoints\Model\Config;
use CommerceMigration\RewardPoints\Model\ResourceModel\Points;

/**
 * Gives points for something a customer did, once and within the limit set for it.
 */
class AwardService
{
    /** @var Config */
    private Config $config;

    /** @var Points */
    private Points $resource;

    /** @var PointsService */
    private PointsService $points;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param Points $resource
     * @param PointsService $points
     */
    public function __construct(Config $config, Points $resource, PointsService $points)
    {
        $this->config = $config;
        $this->resource = $resource;
        $this->points = $points;
    }

    /**
     * Award the award service.
     *
     * @param int $customerId
     * @param int $websiteId
     * @param Change $change Its entity, when it has one, is rewarded once.
     * @param int $limit How often this action is rewarded, 0 for no limit.
     * @return int Points added.
     */
    public function award(int $customerId, int $websiteId, Change $change, int $limit = 0): int
    {
        if ($customerId === 0) {
            return 0;
        }

        if ($change->getDelta() <= 0) {
            return 0;
        }

        if (!$this->config->isEnabled($websiteId)) {
            return 0;
        }

        $action = $change->getAction();
        $entity = $change->getEntity();
        if ($entity !== null) {
            if ($this->resource->countEntries($customerId, $websiteId, $action, $entity) > 0) {
                return 0;
            }
        }

        if ($limit > 0) {
            if ($this->resource->countEntries($customerId, $websiteId, $action) >= $limit) {
                return 0;
            }
        }

        return $this->points->change($customerId, $websiteId, $change);
    }
}
