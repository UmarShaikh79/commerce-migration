<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Test\Unit\Data;

use CommerceMigration\RewardPoints\Data\Rate;
use PHPUnit\Framework\TestCase;

/**
 * Points never pay more than they are worth, and only full steps earn.
 */
class RateTest extends TestCase
{
    public function testExchange(): void
    {
        $rate = new Rate(100, 5.0);

        // Only full steps of the rate count, as Commerce.
        self::assertSame(10.0, $rate->toAmount(250));
        self::assertSame(300, $rate->pointsFor(10.01));
        self::assertSame(200, $rate->pointsFor(10.0));
        self::assertSame(100, $rate->earned(9.99));
    }

    public function testNoRateGivesNothing(): void
    {
        $rate = new Rate();

        self::assertSame(0.0, $rate->toAmount(100));
        self::assertSame(0, $rate->pointsFor(10.0));
        self::assertSame(0, $rate->earned(10.0));
    }
}
