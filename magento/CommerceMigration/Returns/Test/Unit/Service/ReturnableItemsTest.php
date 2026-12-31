<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Test\Unit\Service;

use CommerceMigration\Returns\Model\Config;
use CommerceMigration\Returns\Model\ResourceModel\Returns;
use CommerceMigration\Returns\Service\ReturnableItems;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Item;
use PHPUnit\Framework\TestCase;

/**
 * How many units of an order line can still go back.
 */
class ReturnableItemsTest extends TestCase
{
    /**
     * @return void
     */
    public function testReturnedRefundedAndRequestedUnitsAreTakenOff(): void
    {
        self::assertSame(3.0, $this->returnable(3, 0, 0, 0, 1));
        self::assertSame(1.0, $this->returnable(3, 2, 0, 2, 1));
        self::assertSame(1.0, $this->returnable(3, 0, 2, 0, 1));
        self::assertSame(0.0, $this->returnable(3, 0, 0, 3, 1));
        self::assertSame(0.0, $this->returnable(0, 0, 0, 0, 1));
    }

    /**
     * The product's switch wins; "use config" follows the store.
     *
     * @return void
     */
    public function testTheProductSwitchDecides(): void
    {
        self::assertSame(0.0, $this->returnable(3, 0, 0, 0, 0));
        self::assertSame(3.0, $this->returnable(3, 0, 0, 0, 2, true));
        self::assertSame(0.0, $this->returnable(3, 0, 0, 0, 2, false));
    }

    /**
     * Units of one line that can go back.
     *
     * @param float $shipped
     * @param float $returned
     * @param float $refunded
     * @param float $requested
     * @param int $choice
     * @param bool $allowed
     * @return float
     */
    private function returnable(
        float $shipped,
        float $returned,
        float $refunded,
        float $requested,
        int $choice,
        bool $allowed = true
    ): float {
        $data = ['item_id' => 7, 'product_id' => 2, 'product_type' => 'simple', 'qty_shipped' => $shipped,
            'qty_returned' => $returned, 'qty_refunded' => $refunded];
        $item = $this->createMock(Item::class);
        $item->method('getItemId')->willReturn(7);
        $item->method('getProductId')->willReturn(2);
        $item->method('getQtyShipped')->willReturn($data['qty_shipped']);
        $item->method('getQtyReturned')->willReturn($data['qty_returned']);
        $item->method('getQtyRefunded')->willReturn($data['qty_refunded']);
        $order = $this->createMock(Order::class);
        $order->method('getItems')->willReturn([$item]);
        $product = $this->createMock(Product::class);
        $product->method('getData')->willReturn($choice);
        $products = $this->createMock(ProductRepositoryInterface::class);
        $products->method('getById')->willReturn($product);
        $returns = $this->createMock(Returns::class);
        $returns->method('requested')->willReturn([7 => $requested]);
        $config = $this->createMock(Config::class);
        $config->method('productsAllowed')->willReturn($allowed);

        $lines = (new ReturnableItems($returns, $products, $config))->of($order);

        return $lines[7]['qty'] ?? 0.0;
    }
}
