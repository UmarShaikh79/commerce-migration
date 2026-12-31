<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Test\Unit\Service;

use CommerceMigration\RewardPoints\Data\Change;
use CommerceMigration\RewardPoints\Model\Config;
use CommerceMigration\RewardPoints\Model\ResourceModel\Points;
use CommerceMigration\RewardPoints\Service\AwardService;
use CommerceMigration\RewardPoints\Service\PointsService;
use PHPUnit\Framework\TestCase;

/**
 * One thing is rewarded once, and no more often than the limit.
 */
class AwardServiceTest extends TestCase
{
    /**
     * @return void
     */
    public function testTheSameThingIsNotRewardedTwice(): void
    {
        $this->assertSame(0, $this->award(1, 9, 0));
    }

    /**
     * @return void
     */
    public function testNothingPastTheLimit(): void
    {
        $this->assertSame(0, $this->award(2, null, 2));
    }

    /**
     * @return void
     */
    public function testWithinTheLimitItIsGiven(): void
    {
        $this->assertSame(25, $this->award(1, null, 2));
    }

    /**
     * @param int $entries
     * @param int|null $entity
     * @param int $limit
     * @return int
     */
    private function award(int $entries, ?int $entity, int $limit): int
    {
        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturn(true);
        $resource = $this->createStub(Points::class);
        $resource->method('countEntries')->willReturn($entries);
        $points = $this->createStub(PointsService::class);
        $points->method('change')->willReturn(25);

        return (new AwardService($config, $resource, $points))
            ->award(7, 1, new Change(25, PointsService::REVIEW, '', $entity), $limit);
    }
}
