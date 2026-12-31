<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Convert;

use CommerceMigration\Data\Convert\TableKey;
use CommerceMigration\ResourceModel\Convert\ConvertDatabase;
use CommerceMigration\Service\Convert\Conversion;
use CommerceMigration\Service\Convert\Planner;
use PHPUnit\Framework\TestCase;

/**
 * Only a cascading key proves that an orphan row may be removed.
 */
class OrphanVersionsTest extends TestCase
{
    public function testARowUnderACascadingKeyIsListed(): void
    {
        $found = (new Planner())->orphanVersions($this->conversion('CASCADE'));

        self::assertSame(['cms_block_store'], array_keys($found));
        self::assertStringContainsString('o.row_id = t.row_id', $found['cms_block_store'][0]);
    }

    public function testAKeyThatDoesNotCascadeProvesNothing(): void
    {
        self::assertSame([], (new Planner())->orphanVersions($this->conversion('NO ACTION')));
    }

    private function conversion(string $onDelete): Conversion
    {
        $key = new TableKey();
        $key->setTable('cms_block_store')->setColumns(['row_id'])->setType(TableKey::FOREIGN);
        $key->setParent('cms_block')->setParentColumns(['row_id'])->setOnDelete($onDelete);

        $database = $this->createMock(ConvertDatabase::class);
        $database->method('name')->willReturnCallback(static fn (string $name): string => $name);
        $database->method('hasTable')->willReturn(true);
        $database->method('foreignKeys')->willReturn([$key]);
        $entities = [
            'cms_block' => ['id' => 'block_id', 'sequence' => 'sequence_cms_block', 'add_id' => ['cms_block_store']],
        ];

        return new Conversion($database, [], $entities, sys_get_temp_dir());
    }
}
