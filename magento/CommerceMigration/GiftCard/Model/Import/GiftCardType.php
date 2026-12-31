<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Import;

use CommerceMigration\GiftCard\Mapper\ImportColumnMapper;
use CommerceMigration\GiftCard\Model\ResourceModel\Amounts;
use Magento\Catalog\Model\ResourceModel\Product\Attribute\CollectionFactory as AttributeCollectionFactory;
use Magento\CatalogImportExport\Model\Import\Product;
use Magento\CatalogImportExport\Model\Import\Product\StoreResolver;
use Magento\CatalogImportExport\Model\Import\Product\Type\AbstractType;
use Magento\Eav\Model\ResourceModel\Entity\Attribute\Set\CollectionFactory as SetCollectionFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\EntityManager\MetadataPool;

/**
 * Lets the product import read gift card products.
 */
class GiftCardType extends AbstractType
{
    private const NO_AMOUNT = 'giftCardAmountMissing';

    /** @var array<string, string> */
    protected $_messageTemplates = [self::NO_AMOUNT => 'Amount for giftcard is not specified'];

    /** @var ImportColumnMapper */
    private ImportColumnMapper $columns;

    /** @var Amounts */
    private Amounts $amounts;

    /** @var StoreResolver */
    private StoreResolver $storeResolver;

    /**
     * Constructor.
     *
     * @param SetCollectionFactory $attrSetColFac
     * @param AttributeCollectionFactory $prodAttrColFac
     * @param ResourceConnection $resource
     * @param array $params
     * @param ImportColumnMapper $columns
     * @param Amounts $amounts
     * @param StoreResolver $storeResolver
     * @param MetadataPool|null $metadataPool
     */
    public function __construct(
        SetCollectionFactory $attrSetColFac,
        AttributeCollectionFactory $prodAttrColFac,
        ResourceConnection $resource,
        array $params,
        ImportColumnMapper $columns,
        Amounts $amounts,
        StoreResolver $storeResolver,
        ?MetadataPool $metadataPool = null
    ) {
        parent::__construct($attrSetColFac, $prodAttrColFac, $resource, $params, $metadataPool);
        $this->columns = $columns;
        $this->amounts = $amounts;
        $this->storeResolver = $storeResolver;
    }

    /**
     * @inheritdoc
     */
    public function isRowValid(array $rowData, $rowNum, $isNewProduct = true)
    {
        $valid = parent::isRowValid($rowData, $rowNum, $isNewProduct);
        if (!$isNewProduct) {
            return $valid;
        }

        if ($this->_entityModel->getRowScope($rowData) !== Product::SCOPE_DEFAULT) {
            return $valid;
        }

        if ($this->columns->hasPrice($rowData)) {
            return $valid;
        }

        $this->_entityModel->addRowError(self::NO_AMOUNT, $rowNum, 'giftcard_amount');

        return false;
    }

    /**
     * @inheritdoc
     */
    public function prepareAttributesWithDefaultValueForSave(array $rowData, $withDefaultValue = true)
    {
        $attributes = parent::prepareAttributesWithDefaultValueForSave($rowData, $withDefaultValue);
        if ($this->_entityModel->getRowScope($rowData) !== Product::SCOPE_DEFAULT) {
            return $attributes;
        }

        return array_merge($attributes, $this->columns->attributes($rowData));
    }

    /**
     * @inheritdoc
     */
    public function saveData()
    {
        while ($bunch = $this->_entityModel->getNextBunch()) {
            $saved = $this->_entityModel->getNewSku();
            foreach ($bunch as $rowNum => $row) {
                $product = $saved[strtolower((string) ($row[Product::COL_SKU] ?? ''))] ?? null;
                if ($product === null) {
                    continue;
                }

                if ($product['type_id'] !== $this->_type) {
                    continue;
                }

                if ($this->_entityModel->isRowAllowedToImport($row, $rowNum)) {
                    $this->saveAmounts($row, (int) $product[$this->getProductEntityLinkField()]);
                }
            }
        }

        return $this;
    }

    /**
     * Save amounts.
     *
     * @param array<string,mixed> $row
     * @param int $productId
     * @return void
     */
    private function saveAmounts(array $row, int $productId): void
    {
        $values = $this->columns->amounts($row, $this->_entityModel->getMultipleValueSeparator());
        $attribute = $this->retrieveAttributeFromCache('giftcard_amounts');
        if ($values === null) {
            return;
        }

        if (empty($attribute['id'])) {
            return;
        }

        $websiteId = empty($row['website_code'])
            ? 0
            : (int) $this->storeResolver->getWebsiteCodeToId($row['website_code']);
        $this->amounts->replaceForWebsite($productId, (int) $attribute['id'], $websiteId, $values);
    }
}
