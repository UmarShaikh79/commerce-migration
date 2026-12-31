<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Test\Unit\Service;

use CommerceMigration\CategoryPermissions\Data\Access;
use CommerceMigration\CategoryPermissions\Service\PermissionResolver;
use PHPUnit\Framework\TestCase;

/**
 * Inheritance of category permissions, as Commerce does it.
 */
class PermissionResolverTest extends TestCase
{
    private const PATHS = [2 => [1, 2], 5 => [1, 2, 5], 7 => [1, 2, 5, 7]];

    public function testAChildStatesItsOwnAndTakesTheRestFromItsParent(): void
    {
        $index = (new PermissionResolver())->index(self::PATHS, [
            $this->row(2, null, -2, 0, 0),
            $this->row(5, null, -1, -2, 0),
        ]);

        self::assertSame(-2, $index[2]['grant_checkout_items']);
        self::assertSame(-1, $index[7]['grant_catalog_category_view']);
        self::assertSame(-2, $index[7]['grant_catalog_product_price']);
    }

    public function testAGroupRowReplacesTheGeneralRowAsAWhole(): void
    {
        $index = (new PermissionResolver())->index(self::PATHS, [
            $this->row(2, null, -2, 0, 0),
            $this->row(5, null, -1, 0, 0),
            $this->row(5, 3, 0, -2, 0),
        ]);

        self::assertSame(0, $index[5]['grant_catalog_category_view']);
        self::assertSame(-2, $index[5]['grant_catalog_product_price']);
    }

    public function testAProductIsOpenWhenAnyRuledCategoryAllowsIt(): void
    {
        $resolver = new PermissionResolver();
        $deny = ['grant_catalog_category_view' => -2, 'grant_catalog_product_price' => -2,
            'grant_checkout_items' => -2];
        $allow = ['grant_catalog_category_view' => -1, 'grant_catalog_product_price' => 0,
            'grant_checkout_items' => 0];
        $open = new Access(true, true, true);

        self::assertFalse($resolver->product([$deny], $open)->canView());
        self::assertTrue($resolver->product([$deny, $allow], $open)->canView());
        self::assertTrue($resolver->product([], $open)->canBuy());
        self::assertFalse($resolver->product([], new Access(true, false, true))->canBuy());
    }

    /**
     * A stored row.
     */
    private function row(int $category, ?int $group, int $view, int $price, int $checkout): array
    {
        return ['category_id' => $category, 'customer_group_id' => $group, 'grant_catalog_category_view' => $view,
            'grant_catalog_product_price' => $price, 'grant_checkout_items' => $checkout];
    }
}
