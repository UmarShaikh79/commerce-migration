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
use CommerceMigration\Service\Convert\OwnTableDetector;
use PHPUnit\Framework\TestCase;

class OwnTableDetectorTest extends TestCase
{
    private const ENTITIES = [
        'catalog_product_entity' => ['id' => 'entity_id', 'sequence' => 'sequence_product'],
        'cms_block' => ['id' => 'block_id', 'sequence' => 'sequence_cms_block'],
    ];

    public function testAKeySaysWhatAColumnHolds(): void
    {
        $key = new TableKey();
        $key->setTable('acme_ref')->setColumns(['block_ref'])->setType(TableKey::FOREIGN);
        $key->setParent('cms_block')->setParentColumns(['row_id']);
        $detection = (new OwnTableDetector())->execute($this->conversion([], [], [$key]));

        $this->assertSame(['cms_block' => ['acme_ref' => 'block_ref']], $detection->getDefinitions()['translate']);
        $this->assertSame([], $detection->getBlockers());
    }

    public function testARowIdThatFitsOneEntityOnlyIsTaken(): void
    {
        // Values that are no row_id, per table and entity.
        $strays = ['acme_extra|catalog_product_entity|row_id' => 1];
        $detection = (new OwnTableDetector())->execute($this->conversion(['acme_extra'], $strays));

        $this->assertSame(['cms_block' => ['acme_extra']], $detection->getDefinitions()['add_id']);
    }

    public function testARowIdThatFitsTwoEntitiesIsLeftToStopTheRun(): void
    {
        $detection = (new OwnTableDetector())->execute($this->conversion(['acme_extra'], []));

        $this->assertSame([], $detection->getDefinitions()['add_id']);
    }

    public function testAProductIdThatIsOnlyARowIdIsTranslated(): void
    {
        $strays = ['acme_link|catalog_product_entity|entity_id' => 2];
        $detection = (new OwnTableDetector())->execute($this->conversion([], $strays, [], ['acme_link']));

        $this->assertSame(
            ['catalog_product_entity' => ['acme_link' => 'product_id']],
            $detection->getDefinitions()['translate']
        );
    }

    public function testAProductIdThatCouldBeEitherStops(): void
    {
        $detection = (new OwnTableDetector())->execute($this->conversion([], [], [], ['acme_link'], 3));

        $this->assertStringContainsString('could hold either id', $detection->getBlockers()[0]);
    }

    public function testAProductIdDeclaredAsAnEntityIdIsLeft(): void
    {
        $entities = self::ENTITIES;
        $entities['catalog_product_entity']['keep'] = ['acme_link' => 'product_id'];
        $conversion = $this->conversion([], [], [], ['acme_link'], 3, $entities);

        $this->assertSame([], (new OwnTableDetector())->execute($conversion)->getBlockers());
    }

    public function testDeletedProductsAreNotedAndKept(): void
    {
        $strays = [
            'acme_link|catalog_product_entity|entity_id' => 1,
            'acme_link|catalog_product_entity|row_id' => 4,
        ];
        $detection = (new OwnTableDetector())->execute($this->conversion([], $strays, [], ['acme_link']));

        $this->assertSame([], $detection->getDefinitions()['translate']);
        $this->assertSame([], $detection->getBlockers());
        $this->assertStringContainsString('1 rows match no', $detection->getNotes()[0]);
    }

    public function testABlockIdThatCouldBeARowIdStops(): void
    {
        $detection = (new OwnTableDetector())->execute($this->conversion([], [], [], [], 2, self::ENTITIES, [
            ['acme_slot', 'block_id'],
        ]));

        $this->assertStringContainsString('acme_slot.block_id could be a row_id', $detection->getBlockers()[0]);
        $this->assertSame([], $detection->getDefinitions()['translate']);
    }

    public function testABlockIdOfTheModulesOwnIsLeft(): void
    {
        $strays = ['acme_slot|cms_block|row_id' => 3];
        $columns = [['acme_slot', 'block_id']];
        $conversion = $this->conversion([], $strays, [], [], 2, self::ENTITIES, $columns);

        $this->assertSame([], (new OwnTableDetector())->execute($conversion)->getBlockers());
    }

    public function testABlockIdReadTheSameEitherWayIsLeft(): void
    {
        $columns = [['acme_slot', 'block_id']];
        $conversion = $this->conversion([], [], [], [], 0, self::ENTITIES, $columns);

        $this->assertSame([], (new OwnTableDetector())->execute($conversion)->getBlockers());
    }

    /**
     * @param string[] $rowIdTables Tables with a row_id column.
     * @param array<string, int> $strays "table|entity|parent column" => values without a parent.
     * @param TableKey[] $keys
     * @param string[] $productTables Tables with a product_id column.
     * @param int $different Rows where the two readings of a value differ.
     */
    private function conversion(
        array $rowIdTables,
        array $strays,
        array $keys = [],
        array $productTables = [],
        int $different = 0,
        array $entities = self::ENTITIES,
        array $otherColumns = []
    ): Conversion {
        $database = $this->createMock(ConvertDatabase::class);
        $database->method('name')->willReturnCallback(static fn (string $name): string => $name);
        $database->method('hasTable')->willReturn(true);
        $database->method('foreignKeys')->willReturn($keys);
        $database->method('tablesWithColumn')->willReturn($rowIdTables);
        $columns = ['row_id' => ['extra' => ''], 'product_id' => ['extra' => '']];
        $database->method('columns')->willReturnCallback(
            static fn (string $table) => $table === 'acme_slot' ? ['block_id' => ['extra' => '']] : $columns
        );
        $database->method('integerColumns')->willReturn(
            array_merge(
                array_map(static fn (string $table): array => [$table, 'product_id'], $productTables),
                $otherColumns
            )
        );
        $database->method('value')->willReturnCallback(
            static function (string $sql) use ($strays, $different): string {
                if (str_contains($sql, ' JOIN ')) {
                    return (string) $different;
                }

                $parent = '/FROM (\w+) t .*FROM (\w+) p WHERE p\.(\w+) =/';
                if (preg_match($parent, $sql, $found) !== 1) {
                    return '2';
                }

                return (string) ($strays["$found[1]|$found[2]|$found[3]"] ?? 0);
            }
        );

        return new Conversion($database, [], $entities, sys_get_temp_dir());
    }
}
