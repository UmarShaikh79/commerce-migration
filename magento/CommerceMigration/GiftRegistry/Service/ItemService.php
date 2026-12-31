<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Service;

use CommerceMigration\GiftRegistry\Data\Item;
use CommerceMigration\GiftRegistry\Data\Registry;
use CommerceMigration\GiftRegistry\Exception\RegistryException;
use CommerceMigration\GiftRegistry\Model\ResourceModel\Items;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The products of a registry the caller has already proved to be the customer's.
 */
class ItemService
{
    /** Products with nothing to send. */
    private const REFUSED = ['virtual', 'downloadable', 'giftcard'];

    /** Parts of a request that are about the page, not the product. */
    private const NOT_OPTIONS = ['form_key', 'uenc', 'registry_id', 'product', 'item', 'qty', 'related_product',
        'selected_configurable_option', 'entity', 'source'];

    /** @var Items */
    private Items $items;

    /** @var ProductRepositoryInterface */
    private ProductRepositoryInterface $products;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /**
     * Constructor.
     *
     * @param Items $items
     * @param ProductRepositoryInterface $products
     * @param StoreManagerInterface $stores
     */
    public function __construct(Items $items, ProductRepositoryInterface $products, StoreManagerInterface $stores)
    {
        $this->items = $items;
        $this->products = $products;
        $this->stores = $stores;
    }

    /**
     * The wished products.
     *
     * @param Registry $registry
     * @return Item[]
     */
    public function all(Registry $registry): array
    {
        return $this->items->ofRegistry($registry->id);
    }

    /**
     * The product of a wished item; nothing when it is gone.
     *
     * @param Item $item
     * @return Product|null
     */
    public function product(Item $item): ?Product
    {
        try {
            return $this->products->getById($item->productId, false, (int) $this->stores->getStore()->getId());
        } catch (NoSuchEntityException $exception) {
            return null;
        }
    }

    /**
     * Adds a product with its chosen options; the same choice again raises the quantity.
     *
     * @param Registry $registry
     * @param int $productId
     * @param float $qty
     * @param array<string,mixed> $request
     * @return void
     * @throws RegistryException
     */
    public function add(Registry $registry, int $productId, float $qty, array $request = []): void
    {
        try {
            $product = $this->products->getById($productId, false, (int) $this->stores->getStore()->getId(), true);
        } catch (NoSuchEntityException $exception) {
            throw new RegistryException(__('There is no such product.'), $exception);
        }

        if (in_array($product->getTypeId(), self::REFUSED, true)) {
            throw new RegistryException(__("You can't add virtual, downloadable or gift card products."));
        }

        if ($qty <= 0) {
            throw new RegistryException(__('Enter a quantity.'));
        }

        $options = array_diff_key($request, array_flip(self::NOT_OPTIONS));
        $candidates = $product->getTypeInstance()->prepareForCartAdvanced(
            new DataObject($options + ['qty' => $qty, 'product' => $productId]),
            clone $product,
            \Magento\Catalog\Model\Product\Type\AbstractType::PROCESS_MODE_FULL
        );
        if (is_string($candidates)) {
            throw new RegistryException(__('%1', (string) $candidates));
        }

        if ($candidates instanceof \Magento\Framework\Phrase) {
            throw new RegistryException(__('%1', (string) $candidates));
        }

        foreach ($this->all($registry) as $existing) {
            if ($existing->productId !== $productId) {
                continue;
            }

            if ($this->options($existing) != $options) {
                continue;
            }

            $existing->qty += $qty;
            $this->items->update($existing);

            return;
        }

        $item = new Item();
        $item->registryId = $registry->id;
        $item->productId = $productId;
        $item->qty = $qty;
        $item->buyRequest = $options + ['qty' => $qty, 'product' => $productId];
        $this->items->add($item);
    }

    /**
     * Adds by the code the shopper typed.
     *
     * @param Registry $registry
     * @param string $sku
     * @param float $qty
     * @return void
     * @throws RegistryException
     */
    public function addSku(Registry $registry, string $sku, float $qty): void
    {
        try {
            $product = $this->products->get(trim($sku));
        } catch (NoSuchEntityException $exception) {
            throw new RegistryException(__('There is no such product.'), $exception);
        }

        $this->add($registry, (int) $product->getId(), $qty);
    }

    /**
     * Changes quantities and notes, and removes the ticked ones.
     *
     * @param Registry $registry
     * @param array<int,array<string,mixed>> $rows By item id.
     * @return void
     */
    public function update(Registry $registry, array $rows): void
    {
        foreach ($this->all($registry) as $item) {
            $row = $rows[$item->id] ?? null;
            if ($row === null) {
                continue;
            }

            $qty = (float) ($row['qty'] ?? $item->qty);
            if (!empty($row['delete'])) {
                $this->items->delete($item->id);
                continue;
            }

            if ($qty <= 0) {
                $this->items->delete($item->id);
                continue;
            }

            $item->qty = $qty;
            $item->note = trim((string) ($row['note'] ?? ''));
            $this->items->update($item);
        }
    }

    /**
     * An item's chosen options without quantity and product.
     *
     * @param Item $item
     * @return array<string, mixed>
     */
    private function options(Item $item): array
    {
        return array_diff_key($item->buyRequest, array_flip(self::NOT_OPTIONS));
    }
}
