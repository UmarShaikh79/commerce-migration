<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Test\Unit\Service;

use CommerceMigration\ScheduledContent\Data\Change;
use CommerceMigration\ScheduledContent\Data\Update;
use CommerceMigration\ScheduledContent\Exception\ChangeException;
use CommerceMigration\ScheduledContent\Model\ResourceModel\Updates;
use CommerceMigration\ScheduledContent\Service\OverlapCheck;
use PHPUnit\Framework\TestCase;

class OverlapCheckTest extends TestCase
{
    /**
     * Two updates overlap when one starts while the other still holds its value.
     *
     * @return void
     */
    public function testPeriods(): void
    {
        $check = new OverlapCheck($this->createMock(Updates::class));
        $held = $this->update('2027-01-02', '2027-01-05');

        self::assertTrue($check->overlaps($held, $this->update('2027-01-03', null)));
        self::assertTrue($check->overlaps($this->update('2027-01-01', '2027-01-03'), $held));
        self::assertTrue($check->overlaps($held, $this->update('2027-01-02', null)));
        self::assertFalse($check->overlaps($held, $this->update('2027-01-05', null)));
        self::assertFalse($check->overlaps($held, $this->update('2027-01-01', null)));
    }

    /**
     * The other update is named.
     *
     * @return void
     */
    public function testRefuses(): void
    {
        $updates = $this->createMock(Updates::class);
        $updates->method('othersChanging')->willReturn([$this->update('2027-01-02', '2027-01-05')]);
        $change = new Change();
        $change->field = 'price';

        $this->expectException(ChangeException::class);
        (new OverlapCheck($updates))->assertFree($this->update('2027-01-03', null), $change);
    }

    /**
     * An update of a period.
     *
     * @param string $start
     * @param string|null $end
     * @return Update
     */
    private function update(string $start, ?string $end): Update
    {
        $update = new Update();
        $update->name = 'sale';
        $update->startAt = $start;
        $update->endAt = $end;

        return $update;
    }
}
