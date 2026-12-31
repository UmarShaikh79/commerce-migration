<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Model\ResourceModel;

use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;

/**
 * Products whose SKU or name holds what was typed.
 */
class SkuSearch
{
    /** @var CollectionFactory */
    private CollectionFactory $collections;

    /** @var Visibility */
    private Visibility $visibility;

    /**
     * Constructor.
     *
     * @param CollectionFactory $collections
     * @param Visibility $visibility
     */
    public function __construct(
        CollectionFactory $collections,
        Visibility $visibility
    ) {
        $this->collections = $collections;
        $this->visibility = $visibility;
    }

    /**
     * The collection is the store's own, so that whatever limits what a customer sees applies here too.
     *
     * @param string $term
     * @param int $limit
     * @return array<int, array{sku: string, name: string}>
     */
    public function find(string $term, int $limit = 10): array
    {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';
        $collection = $this->collections->create();
        $collection->addAttributeToSelect('name')
            ->addAttributeToFilter('status', Status::STATUS_ENABLED)
            ->setVisibility($this->visibility->getVisibleInSiteIds())
            ->addStoreFilter()
            ->addAttributeToFilter([['attribute' => 'sku', 'like' => $like], ['attribute' => 'name', 'like' => $like]])
            ->setPageSize($limit)
            ->setCurPage(1);

        $found = [];
        foreach ($collection as $product) {
            $found[] = ['sku' => (string) $product->getSku(), 'name' => (string) $product->getName()];
        }

        return $found;
    }
}
