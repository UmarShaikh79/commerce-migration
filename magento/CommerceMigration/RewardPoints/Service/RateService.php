<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Service;

use CommerceMigration\RewardPoints\Data\Rate;
use CommerceMigration\RewardPoints\Exception\BalanceException;
use CommerceMigration\RewardPoints\Model\ResourceModel\Points;

/**
 * The exchange between points and money.
 */
class RateService
{
    // The values Commerce stores in the direction column. Confirm against a store that has rates.
    public const SPEND = 1;

    public const EARN = 2;

    /** @var \CommerceMigration\RewardPoints\Model\ResourceModel\Points */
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
     * Get the rate of a customer group on a website.
     *
     * @param int $websiteId
     * @param int $groupId
     * @param int $direction
     * @return Rate
     */
    public function get(int $websiteId, int $groupId, int $direction): Rate
    {
        $row = $this->resource->rate($websiteId, $groupId, $direction);

        return new Rate((int) ($row['points'] ?? 0), (float) ($row['currency_amount'] ?? 0));
    }

    /**
     * Save a rate an administrator entered.
     *
     * @param int $websiteId 0 for all.
     * @param int $groupId 0 for all.
     * @param int $direction
     * @param int $points
     * @param float $amount
     * @return void
     * @throws BalanceException
     */
    public function save(int $websiteId, int $groupId, int $direction, int $points, float $amount): void
    {
        if (!in_array($direction, [self::SPEND, self::EARN], true)) {
            throw new BalanceException(__('Enter points and an amount above zero.'));
        }

        if ($points <= 0) {
            throw new BalanceException(__('Enter points and an amount above zero.'));
        }

        if ($amount <= 0) {
            throw new BalanceException(__('Enter points and an amount above zero.'));
        }

        $this->resource->saveRate([
            'website_id' => $websiteId,
            'customer_group_id' => $groupId,
            'direction' => $direction,
            'points' => $points,
            'currency_amount' => $amount,
        ]);
    }
}
