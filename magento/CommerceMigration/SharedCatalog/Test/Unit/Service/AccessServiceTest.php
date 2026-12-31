<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Test\Unit\Service;

use CommerceMigration\SharedCatalog\Model\Config;
use CommerceMigration\SharedCatalog\Model\ResourceModel\Catalog;
use CommerceMigration\SharedCatalog\Model\ResourceModel\ProductItems;
use CommerceMigration\SharedCatalog\Service\AccessService;
use CommerceMigration\SharedCatalog\Service\GroupResolver;
use PHPUnit\Framework\TestCase;

class AccessServiceTest extends TestCase
{
    public function testAGroupWithoutACatalogSeesEverything(): void
    {
        $this->assertNull($this->service(5, [])->searchableIds());
    }

    public function testAGroupWithACatalogSeesItsProductsOnly(): void
    {
        $this->assertSame([7, 8], $this->service(4, ['entity_id' => 1])->searchableIds());
    }

    private function service(int $groupId, array $catalog): AccessService
    {
        $config = $this->createStub(Config::class);
        $config->method('isActive')->willReturn(true);
        $catalogs = $this->createStub(Catalog::class);
        $catalogs->method('ofGroup')->willReturn($catalog);
        $items = $this->createStub(ProductItems::class);
        $items->method('productIds')->willReturn([7, 8]);
        $groups = $this->createStub(GroupResolver::class);
        $groups->method('get')->willReturn($groupId);

        return new AccessService($config, $catalogs, $items, $groups);
    }
}
