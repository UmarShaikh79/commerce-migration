<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Test\Unit\Mapper;

use CommerceMigration\RewardPoints\Mapper\HistoryMessageMapper;
use CommerceMigration\RewardPoints\Service\PointsService;
use PHPUnit\Framework\TestCase;

class HistoryMessageMapperTest extends TestCase
{
    public function testOwnCommentIsShownAsItIs(): void
    {
        $message = (new HistoryMessageMapper())->message(['action' => 1, 'comment' => 'Order #5']);

        $this->assertSame('Order #5', $message);
    }

    public function testAdministratorCommentIsNotShownToTheCustomer(): void
    {
        $message = (new HistoryMessageMapper())->message(['action' => 0, 'comment' => 'Goodwill after complaint']);

        $this->assertSame('Updated by moderator', $message);
    }

    public function testEarnedAndSpentCodesReadAsInTheOriginalData(): void
    {
        $mapper = new HistoryMessageMapper();
        $data = ['comment' => null, 'additional_data' => '{"increment_id":"000000018"}'];

        $spent = $mapper->message($data + ['action' => PointsService::SPENT]);
        $earned = $mapper->message($data + ['action' => PointsService::ORDER]);

        $this->assertSame(1, PointsService::SPENT);
        $this->assertSame(8, PointsService::ORDER);
        $this->assertSame('Redeemed for order #000000018', $spent);
        $this->assertSame('Earned points for order #000000018', $earned);
    }

    public function testUnknownCodeHasNoReason(): void
    {
        $this->assertSame('', (new HistoryMessageMapper())->message(['action' => 99]));
    }
}
