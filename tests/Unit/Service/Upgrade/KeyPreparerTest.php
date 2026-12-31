<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Upgrade;

use CommerceMigration\Data\Convert\TableKey;
use CommerceMigration\Mapper\Convert\TableKeyMapper;
use CommerceMigration\ResourceModel\Convert\ConvertDatabase;
use CommerceMigration\Service\Convert\OpenSourceSchema;
use CommerceMigration\Service\Upgrade\KeyPreparer;
use PHPUnit\Framework\TestCase;

/**
 * Only a text key that a module declares is removed.
 */
final class KeyPreparerTest extends TestCase
{
    public function testDropsOnlyDeclaredTextKeys(): void
    {
        $schema = new OpenSourceSchema(new TableKeyMapper());
        $declared = $schema->loadModules(dirname(__DIR__, 4) . '/magento', ['CommerceMigration/Company']);

        $database = $this->createMock(ConvertDatabase::class);
        $database->method('textForeignKeys')->willReturn([
            'company.COMPANY_COUNTRY_ID_DIRECTORY_COUNTRY_COUNTRY_ID',
            'other.SOME_KEY',
        ]);
        $database->method('name')->willReturnCallback(static fn (string $name): string => "`$name`");
        $database->expects(self::once())->method('execute')
            ->with('ALTER TABLE `company` DROP FOREIGN KEY `COMPANY_COUNTRY_ID_DIRECTORY_COUNTRY_COUNTRY_ID`');

        (new KeyPreparer())->dropTextKeys($database, $declared, static function (): void {
        });
    }

    public function testModuleWithoutSchemaDeclaresNothing(): void
    {
        $schema = new OpenSourceSchema(new TableKeyMapper());

        self::assertSame([], $schema->loadModules(dirname(__DIR__, 4) . '/magento', ['CommerceMigration/Nothing']));
    }

    public function testAKeyOnAColumnThatIsNotThereYetIsLeftForTheUpgrade(): void
    {
        $key = static function (array $columns): TableKey {
            $key = new TableKey();
            $key->setType(TableKey::UNIQUE);
            $key->setName('U');
            $key->setTable('t');
            $key->setColumns($columns);

            return $key;
        };
        $database = $this->createMock(ConvertDatabase::class);
        $database->method('hasTable')->willReturn(true);
        $database->method('indexes')->willReturn([$key(['a'])]);
        $database->method('columns')->willReturn(['a' => []]);
        $database->expects(self::never())->method('value');
        $database->expects(self::never())->method('execute');

        (new KeyPreparer())->execute($database, ['t' => [$key(['a', 'b'])]], static fn (string $line) => null);
    }
}
