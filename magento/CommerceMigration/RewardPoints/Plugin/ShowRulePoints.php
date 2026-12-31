<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Plugin;

use CommerceMigration\RewardPoints\Model\ResourceModel\Points;
use Magento\SalesRule\Model\Rule\DataProvider;

/**
 * Shows the points of a cart price rule in its admin form.
 */
class ShowRulePoints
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
     * Runs after getData().
     *
     * @param DataProvider $subject
     * @param array|null $result Rule data by rule id.
     * @return array|null
     */
    public function afterGetData(DataProvider $subject, $result)
    {
        foreach (array_keys((array) $result) as $ruleId) {
            $result[$ruleId]['reward_points_delta'] = $this->resource->rulePoints((int) $ruleId) ?: '';
        }

        return $result;
    }
}
