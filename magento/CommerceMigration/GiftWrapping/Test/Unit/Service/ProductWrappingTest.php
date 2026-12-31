<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Test\Unit\Service;

use CommerceMigration\GiftWrapping\Model\Config;
use CommerceMigration\GiftWrapping\Service\ProductWrapping;
use Magento\Catalog\Model\Product;
use PHPUnit\Framework\TestCase;

class ProductWrappingTest extends TestCase
{
    /**
     * The product's answer wins over the shop setting.
     *
     * @return void
     */
    public function testProductChoice(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('allowsItems')->willReturn(true);
        $service = new ProductWrapping($config);

        self::assertTrue($service->isAllowed($this->product(null)));
        self::assertFalse($service->isAllowed($this->product('0')));
        self::assertTrue($service->isAllowed($this->product('2')));
    }

    /**
     * A product with its own availability value.
     *
     * @param string|null $available
     * @return Product
     */
    private function product(?string $available): Product
    {
        $product = $this->createMock(Product::class);
        $product->method('getData')->willReturn($available);

        return $product;
    }
}
