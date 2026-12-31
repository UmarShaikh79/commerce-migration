<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Indexer;

use CommerceMigration\GiftCard\Model\ResourceModel\PriceIndex;
use Magento\Catalog\Model\Indexer\Product\Price\TableMaintainer;
use Magento\Catalog\Model\ResourceModel\Product\Indexer\Price\IndexTableStructureFactory;
use Magento\Catalog\Model\ResourceModel\Product\Indexer\Price\Query\BaseFinalPrice;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Framework\Indexer\DimensionalIndexerInterface;

/**
 * Lists show a gift card at the lowest amount it can be bought for.
 */
class Price implements DimensionalIndexerInterface
{
    private const TYPE = 'giftcard';

    /** @var BaseFinalPrice */
    private BaseFinalPrice $basePrice;

    /** @var IndexTableStructureFactory */
    private IndexTableStructureFactory $structureFactory;

    /** @var TableMaintainer */
    private TableMaintainer $tables;

    /** @var PriceIndex */
    private PriceIndex $priceIndex;

    /** @var EavConfig */
    private EavConfig $eavConfig;

    /**
     * Constructor.
     *
     * @param BaseFinalPrice $basePrice
     * @param IndexTableStructureFactory $structureFactory
     * @param TableMaintainer $tables
     * @param PriceIndex $priceIndex
     * @param EavConfig $eavConfig
     */
    public function __construct(
        BaseFinalPrice $basePrice,
        IndexTableStructureFactory $structureFactory,
        TableMaintainer $tables,
        PriceIndex $priceIndex,
        EavConfig $eavConfig
    ) {
        $this->basePrice = $basePrice;
        $this->structureFactory = $structureFactory;
        $this->tables = $tables;
        $this->priceIndex = $priceIndex;
        $this->eavConfig = $eavConfig;
    }

    /**
     * Execute by dimensions.
     *
     * @param array $dimensions
     * @param \Traversable $entityIds
     * @return void
     */
    public function executeByDimensions(array $dimensions, \Traversable $entityIds)
    {
        $this->tables->createMainTmpTable($dimensions);
        $table = $this->structureFactory->create([
            'tableName' => $this->tables->getMainTmpTable($dimensions),
            'entityField' => 'entity_id',
            'customerGroupField' => 'customer_group_id',
            'websiteField' => 'website_id',
            'taxClassField' => 'tax_class_id',
            'originalPriceField' => 'price',
            'finalPriceField' => 'final_price',
            'minPriceField' => 'min_price',
            'maxPriceField' => 'max_price',
            'tierPriceField' => 'tier_price',
        ]);
        $columns = ['entity_id', 'customer_group_id', 'website_id', 'tax_class_id', 'price', 'final_price',
            'min_price', 'max_price', 'tier_price'];
        $select = $this->basePrice->getQuery($dimensions, self::TYPE, iterator_to_array($entityIds));
        $this->tables->insertFromSelect($select, $table->getTableName(), $columns);
        $this->priceIndex->apply(
            $table->getTableName(),
            $this->attributeId('allow_open_amount'),
            $this->attributeId('open_amount_min')
        );
    }

    /**
     * Attribute id.
     *
     * @param string $code
     * @return int
     */
    private function attributeId(string $code): int
    {
        return (int) $this->eavConfig->getAttribute('catalog_product', $code)->getId();
    }
}
