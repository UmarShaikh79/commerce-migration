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
use CommerceMigration\Service\Upgrade\Module\MultipleWishlistModule;
use PHPUnit\Framework\TestCase;

/**
 * Added only when a customer has several lists, and then the unique key is not put on the table.
 */
final class MultipleWishlistModuleTest extends TestCase
{
    public function testAddedOnlyWhenNeeded(): void
    {
        $database = $this->createStub(ConvertDatabase::class);
        $database->method('customersWithSeveralWishlists')->willReturnOnConsecutiveCalls(0, 3);
        $module = new MultipleWishlistModule();

        self::assertSame('', $module->reason($database));
        self::assertStringContainsString('3 customers', $module->reason($database));
    }

    public function testAddedWhenTheSettingIsOn(): void
    {
        $database = $this->createStub(ConvertDatabase::class);
        $database->method('isSwitchedOn')->willReturn(true);

        self::assertSame('multiple wish lists switched on', (new MultipleWishlistModule())->reason($database));
    }

    public function testItsDisabledKeyIsNotRequired(): void
    {
        $unique = new TableKey();
        $unique->setType(TableKey::UNIQUE);
        $unique->setName('WISHLIST_CUSTOMER_ID');
        $schema = new OpenSourceSchema(new TableKeyMapper());
        $modules = dirname(__DIR__, 4) . '/magento';

        $left = $schema->without(['wishlist' => [$unique]], $modules, ['CommerceMigration/MultipleWishlist']);

        self::assertSame([], $left['wishlist']);
        $declared = $schema->loadModules($modules, ['CommerceMigration/MultipleWishlist'])['wishlist'];
        self::assertSame([TableKey::INDEX], array_map(static fn (TableKey $key) => $key->getType(), $declared));
    }
}
