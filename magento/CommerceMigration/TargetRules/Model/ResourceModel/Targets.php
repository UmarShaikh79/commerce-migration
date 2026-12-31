<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Model\ResourceModel;

use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\CatalogInventory\Api\StockConfigurationInterface;
use Magento\CatalogInventory\Helper\Stock;
use Magento\Framework\DB\Select;

/**
 * Finds the products a rule offers.
 */
class Targets
{
    /** @var CollectionFactory */
    private CollectionFactory $collections;

    /** @var Visibility */
    private Visibility $visibility;

    /** @var Stock */
    private Stock $stock;

    /** @var StockConfigurationInterface */
    private StockConfigurationInterface $stockConfiguration;

    /**
     * Constructor.
     *
     * @param CollectionFactory $collections
     * @param Visibility $visibility
     * @param Stock $stock
     * @param StockConfigurationInterface $stockConfiguration
     */
    public function __construct(
        CollectionFactory $collections,
        Visibility $visibility,
        Stock $stock,
        StockConfigurationInterface $stockConfiguration
    ) {
        $this->collections = $collections;
        $this->visibility = $visibility;
        $this->stock = $stock;
        $this->stockConfiguration = $stockConfiguration;
    }

    /**
     * Ids of visible, priced and available products that meet the condition.
     *
     * @param string|null $condition
     * @param int $storeId
     * @param int $customerGroupId
     * @param int[] $excluded
     * @param int $limit
     * @return int[]
     */
    public function find(?string $condition, int $storeId, int $customerGroupId, array $excluded, int $limit): array
    {
        $collection = $this->collections->create();
        $collection->setStoreId($storeId)
            ->addPriceData($customerGroupId)
            ->setVisibility($this->visibility->getVisibleInCatalogIds());
        if ($condition !== null) {
            $collection->getSelect()->where($condition);
        }

        if ($excluded !== []) {
            $collection->addFieldToFilter('entity_id', ['nin' => $excluded]);
        }

        if (!$this->stockConfiguration->isShowOutOfStock()) {
            $this->stock->addInStockFilterToCollection($collection);
        }

        $select = $collection->getSelect();
        $select->reset(Select::COLUMNS);
        $select->columns('entity_id', 'e');
        $select->limit($limit);

        return array_map('intval', $collection->getConnection()->fetchCol($select));
    }
}
