<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Test\Unit\Service;

use CommerceMigration\ScheduledContent\Data\Update;
use CommerceMigration\ScheduledContent\Exception\ChangeException;
use CommerceMigration\ScheduledContent\Model\ResourceModel\Updates;
use CommerceMigration\ScheduledContent\Service\OverlapCheck;
use CommerceMigration\ScheduledContent\Service\Targets;
use CommerceMigration\ScheduledContent\Service\UpdateEditor;
use CommerceMigration\ScheduledContent\Service\ValueCheck;
use Magento\Framework\Stdlib\DateTime\DateTime;
use PHPUnit\Framework\TestCase;

class UpdateEditorTest extends TestCase
{
    /**
     * A new update must start later.
     *
     * @return void
     */
    public function testPastStart(): void
    {
        $this->expectException(ChangeException::class);
        $this->editor(null)->save(0, 'sale', '', '2026-01-01 00:00:00', null);
    }

    /**
     * The end follows the start.
     *
     * @return void
     */
    public function testEndBeforeStart(): void
    {
        $this->expectException(ChangeException::class);
        $this->editor(null)->save(0, 'sale', '', '2027-02-01 00:00:00', '2027-01-15 00:00:00');
    }

    /**
     * A running update cannot be deleted.
     *
     * @return void
     */
    public function testDeleteRunning(): void
    {
        $running = new Update();
        $running->id = 3;
        $running->status = Update::APPLIED;

        $this->expectException(ChangeException::class);
        $this->editor($running)->delete(3);
    }

    /**
     * The changes of a running update are fixed.
     *
     * @return void
     */
    public function testChangeOfRunning(): void
    {
        $running = new Update();
        $running->id = 3;
        $running->status = Update::APPLIED;

        $this->expectException(ChangeException::class);
        $this->editor($running)->removeChange(3, 1);
    }

    /**
     * An editor at a fixed time.
     *
     * @param Update|null $stored
     * @return UpdateEditor
     */
    private function editor(?Update $stored): UpdateEditor
    {
        $updates = $this->createMock(Updates::class);
        $updates->method('find')->willReturn($stored);
        $dateTime = $this->createMock(DateTime::class);
        $dateTime->method('gmtDate')->willReturn('2026-12-01 00:00:00');

        return new UpdateEditor($updates, new Targets(), new OverlapCheck($updates), new ValueCheck(), $dateTime);
    }
}
