<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Test\Unit\Plugin;

use CommerceMigration\RewardPoints\Data\Change;
use CommerceMigration\RewardPoints\Plugin\NotifyBalanceChange;
use CommerceMigration\RewardPoints\Service\NotificationService;
use CommerceMigration\RewardPoints\Service\PointsService;
use PHPUnit\Framework\TestCase;

class NotifyBalanceChangeTest extends TestCase
{
    public function testChangedBalanceIsAnnounced(): void
    {
        $this->run1(1, 50, PointsService::ADMIN);
    }

    public function testNothingIsSentWhenNothingChanged(): void
    {
        $this->run1(0, 0, PointsService::ADMIN);
    }

    private function run1(int $mails, int $delta, int $action): void
    {
        $notifications = $this->createMock(NotificationService::class);
        $notifications->expects($this->exactly($mails))->method('sendBalanceUpdate')->with(7, 1);
        $plugin = new NotifyBalanceChange($notifications);

        $result = $plugin->afterChange(
            $this->createStub(PointsService::class),
            $delta,
            7,
            1,
            new Change($delta, $action)
        );

        $this->assertSame($delta, $result);
    }
}
