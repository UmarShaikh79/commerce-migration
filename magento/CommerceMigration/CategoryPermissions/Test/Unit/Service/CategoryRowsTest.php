<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Test\Unit\Service;

use CommerceMigration\CategoryPermissions\Model\CacheCleaner;
use CommerceMigration\CategoryPermissions\Model\ResourceModel\Permissions;
use CommerceMigration\CategoryPermissions\Service\CategoryRows;
use Magento\Framework\Exception\LocalizedException;
use PHPUnit\Framework\TestCase;

/**
 * Rows sent with the category form.
 */
class CategoryRowsTest extends TestCase
{
    public function testAllWebsitesAndGroupsAreStoredAsNull(): void
    {
        $permissions = $this->createMock(Permissions::class);
        $permissions->expects(self::once())->method('replaceCategory')->with(5, [[
            'website_id' => null, 'customer_group_id' => 0, 'grant_catalog_category_view' => -2,
            'grant_catalog_product_price' => 0, 'grant_checkout_items' => 0,
        ]]);

        (new CategoryRows($permissions, $this->createMock(CacheCleaner::class)))->save(5, [[
            'website_id' => '-1', 'customer_group_id' => '0', 'grant_catalog_category_view' => '-2',
            'grant_catalog_product_price' => '7',
        ]]);
    }

    public function testTwoRowsOfOneScopeAreRefused(): void
    {
        $this->expectException(LocalizedException::class);
        $row = ['website_id' => '1', 'customer_group_id' => '-1'];

        (new CategoryRows($this->createMock(Permissions::class), $this->createMock(CacheCleaner::class)))
            ->save(5, [$row, $row]);
    }
}
