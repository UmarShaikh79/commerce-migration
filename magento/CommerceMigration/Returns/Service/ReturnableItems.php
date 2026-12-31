<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Service;

use CommerceMigration\Returns\Model\Config;
use CommerceMigration\Returns\Model\ResourceModel\Returns;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderItemInterface;

/**
 * What of an order can still be returned: shipped, less what is approved back, refunded or in a return
 * that is not closed, of products that allow returns.
 */
class ReturnableItems
{
    /** Value of the product field "Enable RMA" that follows the setting. */
    private const USE_CONFIG = 2;

    /** @var Returns */
    private Returns $returns;

    /** @var ProductRepositoryInterface */
    private ProductRepositoryInterface $products;

    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param Returns $returns
     * @param ProductRepositoryInterface $products
     * @param Config $config
     */
    public function __construct(Returns $returns, ProductRepositoryInterface $products, Config $config)
    {
        $this->returns = $returns;
        $this->products = $products;
        $this->config = $config;
    }

    /**
     * The lines that can go back.
     *
     * @param OrderInterface $order
     * @return array<int, array{item: OrderItemInterface, qty: float}> By order item id.
     */
    public function of(OrderInterface $order): array
    {
        $requested = $this->returns->requested((int) $order->getEntityId());
        $items = [];
        foreach ($order->getItems() as $item) {
            if ($item->getParentItemId()) {
                continue;
            }

            if ($item->getIsVirtual()) {
                continue;
            }

            if (!$this->allows($item, $order)) {
                continue;
            }

            $itemId = (int) $item->getItemId();
            $shipped = (float) $item->getQtyShipped();
            $qty = min(
                $shipped - (float) $item->getQtyReturned(),
                $shipped - (float) $item->getQtyRefunded() - ($requested[$itemId] ?? 0.0)
            );
            if ($qty > 0) {
                $items[$itemId] = ['item' => $item, 'qty' => $qty];
            }
        }

        return $items;
    }

    /**
     * Whether the product may be returned; for a configured product the chosen variant decides.
     *
     * @param OrderItemInterface $item
     * @param OrderInterface $order
     * @return bool
     */
    private function allows(OrderItemInterface $item, OrderInterface $order): bool
    {
        $productId = (int) $item->getProductId();
        if ($item->getProductType() === 'configurable') {
            foreach ($order->getItems() as $child) {
                if ((int) $child->getParentItemId() === (int) $item->getItemId()) {
                    $productId = (int) $child->getProductId();
                }
            }
        }

        $storeId = (int) $order->getStoreId();
        try {
            $choice = $this->products->getById($productId, false, $storeId)->getData('is_returnable');
        } catch (NoSuchEntityException $exception) {
            return false;
        }

        if ($choice === null) {
            return $this->config->productsAllowed($storeId);
        }

        if ((int) $choice === self::USE_CONFIG) {
            return $this->config->productsAllowed($storeId);
        }

        return (bool) $choice;
    }
}
