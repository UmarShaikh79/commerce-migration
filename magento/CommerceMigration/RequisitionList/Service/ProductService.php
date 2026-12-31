<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Service;

use CommerceMigration\RequisitionList\Exception\ListException;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Finds the products a customer of this website may buy, and checks the choices made on them.
 */
class ProductService
{
    /** @var \Magento\Catalog\Api\ProductRepositoryInterface */
    private ProductRepositoryInterface $products;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param ProductRepositoryInterface $products
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        ProductRepositoryInterface $products,
        StoreManagerInterface $storeManager
    ) {
        $this->products = $products;
        $this->storeManager = $storeManager;
    }

    /**
     * A product sold on the current website.
     *
     * @param string $sku
     * @return Product
     * @throws ListException
     */
    public function get(string $sku): Product
    {
        $store = $this->storeManager->getStore();
        try {
            $product = $this->products->get($sku, false, (int) $store->getId(), true);
        } catch (NoSuchEntityException $exception) {
            throw new ListException(__('%1: there is no such product.', $sku));
        }

        if ((int) $product->getStatus() !== Status::STATUS_ENABLED) {
            throw new ListException(__('%1: the product is not available.', $sku));
        }

        if (!in_array((int) $store->getWebsiteId(), array_map('intval', $product->getWebsiteIds()), true)) {
            throw new ListException(__('%1: the product is not available.', $sku));
        }

        return $product;
    }

    /**
     * What the cart would hold for these choices. The first entry is the product itself.
     *
     * @param Product $product
     * @param array<string,mixed> $request
     * @return Product[]
     * @throws ListException
     */
    public function prepare(Product $product, array $request = []): array
    {
        $buyRequest = new DataObject($request);
        $candidates = $product->getTypeInstance()->prepareForCartAdvanced($buyRequest, $product, 'full');
        if (is_string($candidates)) {
            throw new ListException(__('%1: %2', $product->getData('sku'), (string) $candidates));
        }

        if ($candidates instanceof \Magento\Framework\Phrase) {
            throw new ListException(__('%1: %2', $product->getData('sku'), (string) $candidates));
        }

        return array_values((array) $candidates);
    }
}
