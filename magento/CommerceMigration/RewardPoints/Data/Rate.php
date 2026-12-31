<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Data;

/**
 * How many points stand for how much money.
 */
class Rate
{
    /** @var int */
    private int $points;

    /** @var float */
    private float $amount;

    /**
     * Constructor.
     *
     * @param int $points
     * @param float $amount
     */
    public function __construct(int $points = 0, float $amount = 0.0)
    {
        $this->points = $points;
        $this->amount = $amount;
    }

    /**
     * Get the points of one step.
     *
     * @return int
     */
    public function getPoints(): int
    {
        return $this->points;
    }

    /**
     * Get the money of one step.
     *
     * @return float
     */
    public function getAmount(): float
    {
        return $this->amount;
    }

    /**
     * Whether the rate can be used.
     *
     * @return bool
     */
    public function isUsable(): bool
    {
        return $this->points > 0 && $this->amount > 0;
    }

    /**
     * What points are worth.
     *
     * @param int $points
     * @return float
     */
    public function toAmount(int $points): float
    {
        return $this->isUsable() ? round(intdiv($points, $this->points) * $this->amount, 4) : 0.0;
    }

    /**
     * Points needed to pay an amount. Rounded up, so that points never pay more than they are worth.
     *
     * @param float $amount
     * @return int
     */
    public function pointsFor(float $amount): int
    {
        return $this->isUsable() ? (int) ceil(round($amount / $this->amount, 6)) * $this->points : 0;
    }

    /**
     * Points earned by spending an amount. Only full steps count.
     *
     * @param float $amount
     * @return int
     */
    public function earned(float $amount): int
    {
        return $this->isUsable() ? (int) floor(round($amount / $this->amount, 6)) * $this->points : 0;
    }
}
