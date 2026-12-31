<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Service\Target;

use CommerceMigration\ScheduledContent\Exception\ChangeException;
use CommerceMigration\ScheduledContent\Model\ResourceModel\AttributeValues;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ResourceModel\Product as ProductResource;

/**
 * Scheduled changes to product attributes.
 */
class ProductTarget implements TargetInterface
{
    private const INDEXERS = [
        'catalog_product_attribute', 'catalog_product_price', 'catalog_product_category', 'catalogsearch_fulltext',
    ];

    /** @var AttributeFields */
    private AttributeFields $attributes;

    /** @var AttributeValues */
    private AttributeValues $values;

    /** @var ProductResource */
    private ProductResource $products;

    /** @var Reindex */
    private Reindex $reindex;

    /**
     * Constructor.
     *
     * @param AttributeFields $attributes
     * @param AttributeValues $values
     * @param ProductResource $products
     * @param Reindex $reindex
     */
    public function __construct(
        AttributeFields $attributes,
        AttributeValues $values,
        ProductResource $products,
        Reindex $reindex
    ) {
        $this->attributes = $attributes;
        $this->values = $values;
        $this->products = $products;
        $this->reindex = $reindex;
    }

    /**
     * @inheritDoc
     */
    public function label(): string
    {
        return (string) __('Product');
    }

    /**
     * @inheritDoc
     */
    public function referenceHint(): string
    {
        return (string) __('SKU');
    }

    /**
     * @inheritDoc
     */
    public function find(string $reference): int
    {
        $id = (int) $this->products->getIdBySku($reference);
        if ($id === 0) {
            throw new ChangeException(__('No product has the SKU %1.', $reference));
        }

        return $id;
    }

    /**
     * @inheritDoc
     */
    public function name(int $entityId): string
    {
        $rows = $this->products->getProductsSku([$entityId]);

        return (string) ($rows[0]['sku'] ?? $entityId);
    }

    /**
     * @inheritDoc
     */
    public function fields(): array
    {
        return $this->attributes->fields(Product::ENTITY);
    }

    /**
     * @inheritDoc
     */
    public function hasStoreValues(): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    public function read(int $entityId, array $fields, int $storeId): array
    {
        $this->assertExists($entityId);
        $values = [];
        foreach ($fields as $code) {
            $attribute = $this->attributes->attribute(Product::ENTITY, $code);
            $values[$code] = $this->values->read($attribute, $entityId, $storeId);
        }

        return $values;
    }

    /**
     * @inheritDoc
     */
    public function write(int $entityId, array $values, int $storeId): void
    {
        $this->assertExists($entityId);
        foreach ($values as $code => $value) {
            $attribute = $this->attributes->attribute(Product::ENTITY, $code);
            if ($value === null) {
                $this->values->delete($attribute, $entityId, $storeId);
                continue;
            }

            $this->values->write($attribute, $entityId, $storeId, $value);
        }

        $this->reindex->row(self::INDEXERS, Product::CACHE_TAG, $entityId);
    }

    /**
     * The product must still be there.
     *
     * @param int $entityId
     * @return void
     * @throws ChangeException
     */
    private function assertExists(int $entityId): void
    {
        if ($this->products->getProductsSku([$entityId]) === []) {
            throw new ChangeException(__('The product %1 no longer exists.', $entityId));
        }
    }
}
