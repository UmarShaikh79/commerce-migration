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
use CommerceMigration\ScheduledContent\Model\ResourceModel\Updates;
use CommerceMigration\ScheduledContent\Service\Target\TargetInterface;
use CommerceMigration\ScheduledContent\Service\Targets;
use CommerceMigration\ScheduledContent\Service\UpdateRunner;
use Magento\Framework\Stdlib\DateTime\DateTime;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class UpdateRunnerTest extends TestCase
{
    /** @var array<int, array<int, mixed>> */
    private array $writes = [];

    /**
     * A start writes the new values and waits for the end.
     *
     * @return void
     */
    public function testStart(): void
    {
        $update = $this->update(Update::WAITING, '2027-01-05');

        self::assertSame(1, $this->runner($update, false)->run());
        self::assertSame(Update::APPLIED, $update->status);
        self::assertSame([[1, ['content' => 'new']], [2, ['content' => 'new']]], $this->writes);
    }

    /**
     * Without an end the update is finished after its start.
     *
     * @return void
     */
    public function testStartWithoutEnd(): void
    {
        $update = $this->update(Update::WAITING, null);
        $this->runner($update, false)->run();

        self::assertSame(Update::DONE, $update->status);
    }

    /**
     * An end puts the old values back.
     *
     * @return void
     */
    public function testEnd(): void
    {
        $update = $this->update(Update::APPLIED, '2027-01-05');
        $this->runner($update, false)->run();

        self::assertSame(Update::ENDED, $update->status);
        self::assertSame([[1, ['content' => 'old']], [2, ['content' => 'old']]], $this->writes);
    }

    /**
     * One failing change puts back what was already written.
     *
     * @return void
     */
    public function testFailureRestores(): void
    {
        $update = $this->update(Update::WAITING, null);

        self::assertSame(0, $this->runner($update, true)->run());
        self::assertSame(Update::FAILED, $update->status);
        self::assertSame('broken', $update->message);
        $expected = [[1, ['content' => 'new']], [1, ['content' => 'old']], [2, ['content' => 'old']]];
        self::assertSame($expected, $this->writes);
    }

    /**
     * An update with a status and an end.
     *
     * @param string $status
     * @param string|null $end
     * @return Update
     */
    private function update(string $status, ?string $end): Update
    {
        $update = new Update();
        $update->id = 5;
        $update->status = $status;
        $update->endAt = $end;

        return $update;
    }

    /**
     * A runner over two changes; the second thing may refuse its new value.
     *
     * @param Update $update
     * @param bool $secondFails
     * @return UpdateRunner
     */
    private function runner(Update $update, bool $secondFails): UpdateRunner
    {
        $changes = [];
        foreach ([1, 2] as $entityId) {
            $change = new Change();
            $change->id = $entityId;
            $change->type = 'cms_block';
            $change->entityId = $entityId;
            $change->field = 'content';
            $change->value = 'new';
            $change->oldValue = 'old';
            $changes[] = $change;
        }

        $updates = $this->createMock(Updates::class);
        $updates->method('due')->willReturn([$update]);
        $updates->method('changes')->willReturn($changes);

        $target = $this->createMock(TargetInterface::class);
        $target->method('read')->willReturn(['content' => 'old']);
        $target->method('write')->willReturnCallback(function (int $id, array $values) use ($secondFails): void {
            if ($secondFails && $id === 2 && $values['content'] === 'new') {
                throw new \RuntimeException('broken');
            }

            $this->writes[] = [$id, $values];
        });

        $dateTime = $this->createMock(DateTime::class);
        $dateTime->method('gmtDate')->willReturn('2027-01-01 00:00:00');

        return new UpdateRunner(
            $updates,
            new Targets(['cms_block' => $target]),
            $dateTime,
            $this->createMock(LoggerInterface::class)
        );
    }
}
