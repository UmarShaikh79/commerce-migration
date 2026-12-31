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
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Scheduled changes to category attributes.
 */
class CategoryTarget implements TargetInterface
{
    private const INDEXERS = ['catalog_category_product', 'catalogsearch_fulltext'];

    /** @var AttributeFields */
    private AttributeFields $attributes;

    /** @var AttributeValues */
    private AttributeValues $values;

    /** @var CategoryRepositoryInterface */
    private CategoryRepositoryInterface $categories;

    /** @var Reindex */
    private Reindex $reindex;

    /**
     * Constructor.
     *
     * @param AttributeFields $attributes
     * @param AttributeValues $values
     * @param CategoryRepositoryInterface $categories
     * @param Reindex $reindex
     */
    public function __construct(
        AttributeFields $attributes,
        AttributeValues $values,
        CategoryRepositoryInterface $categories,
        Reindex $reindex
    ) {
        $this->attributes = $attributes;
        $this->values = $values;
        $this->categories = $categories;
        $this->reindex = $reindex;
    }

    /**
     * @inheritDoc
     */
    public function label(): string
    {
        return (string) __('Category');
    }

    /**
     * @inheritDoc
     */
    public function referenceHint(): string
    {
        return (string) __('Category ID');
    }

    /**
     * @inheritDoc
     */
    public function find(string $reference): int
    {
        return (int) $this->category((int) $reference)->getId();
    }

    /**
     * @inheritDoc
     */
    public function name(int $entityId): string
    {
        try {
            return (string) $this->category($entityId)->getName();
        } catch (ChangeException $exception) {
            return (string) $entityId;
        }
    }

    /**
     * @inheritDoc
     */
    public function fields(): array
    {
        return $this->attributes->fields(Category::ENTITY);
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
        $this->category($entityId);
        $values = [];
        foreach ($fields as $code) {
            $attribute = $this->attributes->attribute(Category::ENTITY, $code);
            $values[$code] = $this->values->read($attribute, $entityId, $storeId);
        }

        return $values;
    }

    /**
     * @inheritDoc
     */
    public function write(int $entityId, array $values, int $storeId): void
    {
        $this->category($entityId);
        foreach ($values as $code => $value) {
            $attribute = $this->attributes->attribute(Category::ENTITY, $code);
            if ($value === null) {
                $this->values->delete($attribute, $entityId, $storeId);
                continue;
            }

            $this->values->write($attribute, $entityId, $storeId, $value);
        }

        $this->reindex->row(self::INDEXERS, Category::CACHE_TAG, $entityId);
    }

    /**
     * The category.
     *
     * @param int $entityId
     * @return \Magento\Catalog\Api\Data\CategoryInterface
     * @throws ChangeException
     */
    private function category(int $entityId)
    {
        try {
            return $this->categories->get($entityId);
        } catch (NoSuchEntityException $exception) {
            throw new ChangeException(__('No category has the ID %1.', $entityId));
        }
    }
}
