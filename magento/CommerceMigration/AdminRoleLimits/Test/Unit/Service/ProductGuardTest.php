<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\Test\Unit\Service;

use CommerceMigration\AdminRoleLimits\Data\Scope;
use CommerceMigration\AdminRoleLimits\Exception\ScopeException;
use CommerceMigration\AdminRoleLimits\Model\ResourceModel\Record;
use CommerceMigration\AdminRoleLimits\Service\CatalogScope;
use CommerceMigration\AdminRoleLimits\Service\ProductGuard;
use Magento\Catalog\Model\Product;
use PHPUnit\Framework\TestCase;

/**
 * What a limited admin may write on a product.
 */
class ProductGuardTest extends TestCase
{
    public function testASharedProductIsNotChangedForAllStores(): void
    {
        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn(9);
        $product->method('getStoreId')->willReturn(0);
        $product->method('getWebsiteIds')->willReturn([1, 2]);

        $this->expectException(ScopeException::class);
        $this->guard([1, 2])->beforeSave(new Scope(true, [1], [1]), $product);
    }

    public function testASharedProductCannotBeDeleted(): void
    {
        $this->expectException(ScopeException::class);
        $this->guard([1, 2])->beforeDelete(new Scope(true, [1], [1]), 9);
    }

    public function testAnotherWebsiteCannotBeChosen(): void
    {
        $product = $this->getMockBuilder(Product::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getId', 'getWebsiteIds'])
            ->getMock();
        $product->method('getWebsiteIds')->willReturn([1, 2]);

        $this->guard([])->beforeSave(new Scope(true, [1], [1]), $product);

        self::assertSame([1], $product->getData('website_ids'));
    }

    private function guard(array $websites): ProductGuard
    {
        $records = $this->createStub(Record::class);
        $records->method('productWebsites')->willReturn($websites);
        $catalog = $this->createStub(CatalogScope::class);
        $catalog->method('ownsProduct')->willReturn(false);
        $catalog->method('seesProduct')->willReturn(true);

        return new ProductGuard($catalog, $records);
    }
}
