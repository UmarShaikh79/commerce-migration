<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Test\Unit\Service;

use CommerceMigration\SharedCatalog\Exception\CatalogException;
use CommerceMigration\SharedCatalog\Model\ResourceModel\CategoryAccess;
use CommerceMigration\SharedCatalog\Model\ResourceModel\ProductItems;
use CommerceMigration\SharedCatalog\Service\CatalogFinder;
use CommerceMigration\SharedCatalog\Service\CategoryService;
use CommerceMigration\SharedCatalog\Service\PermissionSync;
use CommerceMigration\SharedCatalog\Service\ProductService;
use PHPUnit\Framework\TestCase;

class CategoryServiceTest extends TestCase
{
    public function testClosingACategoryTakesOutTheProductsThatAreInNoOtherOpenOne(): void
    {
        $access = $this->createStub(CategoryAccess::class);
        $access->method('categoryIds')->willReturn([3, 4]);
        $access->method('allowed')->willReturn([4]);
        $items = $this->createStub(ProductItems::class);
        $items->method('categoriesOf')->willReturn(['ONLY' => [3], 'BOTH' => [3, 4], 'ELSEWHERE' => [4]]);
        $products = $this->createMock(ProductService::class);
        $products->expects($this->once())->method('unassign')->with(1, ['ONLY']);

        $this->service($access, $items, $products)->unassign(1, [3]);
    }

    public function testRefusesACategoryThatDoesNotExist(): void
    {
        $access = $this->createStub(CategoryAccess::class);
        $access->method('categoryIds')->willReturn([3]);

        $this->expectException(CatalogException::class);
        $this->service($access, $this->createStub(ProductItems::class), $this->createStub(ProductService::class))
            ->assign(1, [99]);
    }

    private function service(CategoryAccess $access, ProductItems $items, ProductService $products): CategoryService
    {
        $finder = $this->createStub(CatalogFinder::class);
        $finder->method('get')->willReturn(['customer_group_id' => 4]);
        $finder->method('groups')->willReturn([4]);

        return new CategoryService($finder, $access, $items, $this->createStub(PermissionSync::class), $products);
    }
}
