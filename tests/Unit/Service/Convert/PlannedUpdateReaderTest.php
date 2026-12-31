<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Convert;

use CommerceMigration\ResourceModel\Convert\ConvertDatabase;
use CommerceMigration\ResourceModel\Convert\RowVersions;
use CommerceMigration\Service\Convert\Conversion;
use CommerceMigration\Service\Convert\PlannedUpdateReader;
use PHPUnit\Framework\TestCase;

/**
 * Updates still to come are read from the row versions.
 */
class PlannedUpdateReaderTest extends TestCase
{
    private const LIVE = [
        'row_id' => 1, 'page_id' => 7, 'created_in' => 1, 'updated_in' => 200, 'title' => 'Home',
        'content' => 'old', 'custom_theme' => null,
    ];

    /**
     * A version still to start becomes a waiting update with its end; what is no field is named.
     */
    public function testWaitingUpdate(): void
    {
        $later = ['row_id' => 2, 'created_in' => 200, 'content' => 'new', 'custom_theme' => '3'] + self::LIVE;
        $rollback = ['row_id' => 3, 'created_in' => 300] + self::LIVE;

        $updates = $this->read([$later, $rollback], [
            200 => $this->stored(200, '2027-01-01 10:00:00', 300),
            300 => $this->stored(300, '2027-01-02 10:00:00'),
        ], self::LIVE);

        self::assertSame([200], array_keys($updates));
        self::assertFalse($updates[200]->running);
        self::assertSame('2027-01-02 10:00:00', $updates[200]->endAt);
        self::assertSame(
            [['entity_type' => 'cms_page', 'entity_id' => 7, 'store_id' => 0, 'field' => 'content',
                'value' => 'new', 'old_value' => null]],
            $updates[200]->changes
        );
        self::assertStringContainsString('custom_theme', $updates[200]->notes[0]);
    }

    /**
     * A version that returns after a running update gives the value to put back.
     */
    public function testRunningUpdate(): void
    {
        $running = ['row_id' => 2, 'created_in' => 50, 'content' => 'sale'] + self::LIVE;
        $rollback = ['row_id' => 3, 'created_in' => 300] + self::LIVE;

        $updates = $this->read([$rollback], [
            50 => $this->stored(50, '2026-01-01 10:00:00', 300),
            300 => $this->stored(300, '2027-01-02 10:00:00'),
        ], $running);

        self::assertTrue($updates[50]->running);
        self::assertSame('sale', $updates[50]->changes[0]['value']);
        self::assertSame('old', $updates[50]->changes[0]['old_value']);
    }

    /**
     * One row of Commerce's updates.
     */
    private function stored(int $id, string $start, ?int $rollback = null): array
    {
        return ['id' => $id, 'name' => 'Sale', 'start_time' => $start, 'rollback_id' => $rollback,
            'moved_to' => null];
    }

    private function read(array $future, array $updates, array $before): array
    {
        $database = $this->createMock(ConvertDatabase::class);
        $database->method('hasTable')->willReturn(true);
        $versions = $this->createMock(RowVersions::class);
        $versions->method('updates')->willReturn($updates);
        $versions->method('after')->willReturn($future);
        $versions->method('before')->willReturn($before);
        $conversion = new Conversion($database, [], ['cms_page' => ['id' => 'page_id']], '');
        $conversion->reference = ['cutoff' => 100];

        return (new PlannedUpdateReader($versions))->read($conversion);
    }
}
