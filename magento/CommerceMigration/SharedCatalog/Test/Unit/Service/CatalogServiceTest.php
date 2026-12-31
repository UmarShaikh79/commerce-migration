<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Test\Unit\Service;

use CommerceMigration\CategoryPermissions\Model\CacheCleaner;
use CommerceMigration\SharedCatalog\Exception\CatalogException;
use CommerceMigration\SharedCatalog\Model\Api\SharedCatalog;
use CommerceMigration\SharedCatalog\Model\ResourceModel\Catalog;
use CommerceMigration\SharedCatalog\Model\ResourceModel\CategoryAccess;
use CommerceMigration\SharedCatalog\Model\ResourceModel\Companies;
use CommerceMigration\SharedCatalog\Model\ResourceModel\ProductItems;
use CommerceMigration\SharedCatalog\Service\CatalogFinder;
use CommerceMigration\SharedCatalog\Service\CatalogService;
use CommerceMigration\SharedCatalog\Service\CategoryService;
use CommerceMigration\SharedCatalog\Service\CompanyAssignService;
use CommerceMigration\SharedCatalog\Service\CustomerGroupService;
use CommerceMigration\SharedCatalog\Service\PermissionSync;
use CommerceMigration\SharedCatalog\Service\PriceService;
use CommerceMigration\SharedCatalog\Service\ProductService;
use Magento\Authorization\Model\UserContextInterface;
use Magento\Store\Api\GroupRepositoryInterface;
use PHPUnit\Framework\TestCase;

class CatalogServiceTest extends TestCase
{
    public function testAPublicCatalogDoesNotBecomeCustom(): void
    {
        $finder = $this->createStub(CatalogFinder::class);
        $finder->method('get')->willReturn(['entity_id' => 1, 'name' => 'Default', 'type' => 1]);
        $data = new SharedCatalog(['entity_id' => 1, 'type' => 0]);

        $this->expectException(CatalogException::class);
        $this->service($finder, $this->createStub(Catalog::class))->save($data);
    }

    public function testThePublicCatalogCannotBeRemoved(): void
    {
        $finder = $this->createStub(CatalogFinder::class);
        $finder->method('get')->willReturn(['type' => 1, 'customer_group_id' => 1]);

        $this->expectException(CatalogException::class);
        $this->service($finder, $this->createStub(Catalog::class))->delete(1);
    }

    public function testTwoCatalogsCannotShareAName(): void
    {
        $catalogs = $this->createStub(Catalog::class);
        $catalogs->method('named')->willReturn(['entity_id' => 4]);
        $data = new SharedCatalog(['name' => 'Wholesale', 'tax_class_id' => 3]);

        $this->expectException(CatalogException::class);
        $this->service($this->createStub(CatalogFinder::class), $catalogs)->save($data);
    }

    public function testRefusesANameAGroupCannotHold(): void
    {
        $data = new SharedCatalog(['name' => str_repeat('a', 33), 'tax_class_id' => 3]);

        $this->expectException(CatalogException::class);
        $this->service($this->createStub(CatalogFinder::class), $this->createStub(Catalog::class))->save($data);
    }

    public function testANewCatalogStartsWithEveryCategoryClosed(): void
    {
        $catalogs = $this->createStub(Catalog::class);
        $catalogs->method('save')->willReturn(9);
        $groups = $this->createStub(CustomerGroupService::class);
        $groups->method('create')->willReturn(12);
        $access = $this->createStub(CategoryAccess::class);
        $access->method('categoryIds')->willReturn([3, 4]);
        $sync = $this->createMock(PermissionSync::class);
        $sync->expects($this->once())->method('state')->with([3, 4], [12], CategoryAccess::DENY);
        $data = new SharedCatalog(['name' => 'Wholesale', 'tax_class_id' => 3]);

        $service = $this->service($this->createStub(CatalogFinder::class), $catalogs, $groups, $access, $sync);

        $this->assertSame(9, $service->save($data));
    }

    public function testTheFirstPublicCatalogClosesEveryOtherCategoryToGuests(): void
    {
        $catalogs = $this->createStub(Catalog::class);
        $catalogs->method('save')->willReturn(9);
        $finder = $this->createStub(CatalogFinder::class);
        $finder->method('get')->willReturn(['customer_group_id' => 12]);
        $access = $this->createStub(CategoryAccess::class);
        $access->method('categoryIds')->willReturn([3, 4]);
        $stated = [];
        $sync = $this->createStub(PermissionSync::class);
        $sync->method('state')->willReturnCallback(
            function (array $categories, array $groups, int $permission) use (&$stated): void {
                $stated[] = [$categories, $groups, $permission];
            }
        );
        $data = new SharedCatalog(['name' => 'Default', 'type' => 1, 'tax_class_id' => 3]);

        $this->service($finder, $catalogs, null, $access, $sync)->save($data);

        $this->assertContains([[3, 4], [CatalogFinder::GUESTS], CategoryAccess::DENY], $stated);
    }

    private function service(
        CatalogFinder $finder,
        Catalog $catalogs,
        ?CustomerGroupService $groups = null,
        ?CategoryAccess $access = null,
        ?PermissionSync $sync = null
    ): CatalogService {
        return new CatalogService(
            $catalogs,
            $finder,
            $groups ?? $this->createStub(CustomerGroupService::class),
            $this->createStub(ProductItems::class),
            $access ?? $this->createStub(CategoryAccess::class),
            $sync ?? $this->createStub(PermissionSync::class),
            $this->createStub(PriceService::class),
            $this->createStub(ProductService::class),
            $this->createStub(CategoryService::class),
            $this->createStub(CompanyAssignService::class),
            $this->createStub(Companies::class),
            $this->createStub(GroupRepositoryInterface::class),
            $this->createStub(UserContextInterface::class),
            $this->createStub(CacheCleaner::class)
        );
    }
}
