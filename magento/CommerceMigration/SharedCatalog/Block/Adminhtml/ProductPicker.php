<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Block\Adminhtml;

use CommerceMigration\SharedCatalog\Model\ResourceModel\ProductItems;
use CommerceMigration\SharedCatalog\Service\CatalogFinder;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Grid\Column;
use Magento\Backend\Block\Widget\Grid\Extended;
use Magento\Backend\Helper\Data;
use Magento\Catalog\Model\Product\Type;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;

/**
 * The store's products in a grid, to tick the ones a catalog gets or loses.
 */
class ProductPicker extends Extended
{
    /** @var CollectionFactory */
    private CollectionFactory $products;

    /** @var ProductItems */
    private ProductItems $items;

    /** @var CatalogFinder */
    private CatalogFinder $finder;

    /** @var Type */
    private Type $types;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Data $backendHelper
     * @param CollectionFactory $products
     * @param ProductItems $items
     * @param CatalogFinder $finder
     * @param Type $types
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        Data $backendHelper,
        CollectionFactory $products,
        ProductItems $items,
        CatalogFinder $finder,
        Type $types,
        array $data = []
    ) {
        $this->products = $products;
        $this->items = $items;
        $this->finder = $finder;
        $this->types = $types;
        parent::__construct($context, $backendHelper, $data);
    }

    /**
     * Get grid url.
     *
     * @return string
     */
    public function getGridUrl()
    {
        return $this->getUrl('sharedcatalogs/manage/picker', ['_current' => true]);
    }

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        parent::_construct();
        $this->setId('sharedcatalog_products');
        $this->setDefaultSort('entity_id');
        $this->setDefaultDir('ASC');
        $this->setUseAjax(true);
    }

    /**
     * @inheritdoc
     */
    protected function _prepareCollection()
    {
        $collection = $this->products->create()->addAttributeToSelect('name');
        $this->items->markListed($collection->getSelect(), $this->groupId());
        $this->setCollection($collection);

        return parent::_prepareCollection();
    }

    /**
     * @inheritdoc
     */
    protected function _prepareColumns()
    {
        $this->addColumn('entity_id', ['header' => __('ID'), 'index' => 'entity_id', 'type' => 'number']);
        $this->addColumn('name', ['header' => __('Name'), 'index' => 'name']);
        $this->addColumn('sku', ['header' => __('SKU'), 'index' => 'sku']);
        $this->addColumn('type_id', [
            'header' => __('Type'),
            'index' => 'type_id',
            'type' => 'options',
            'options' => $this->types->getOptionArray(),
        ]);
        $this->addColumn('listed', [
            'header' => __('In This Catalog'),
            'index' => 'listed',
            'type' => 'options',
            'options' => [1 => __('Yes'), 0 => __('No')],
            'filter_condition_callback' => [$this, 'filterListed'],
        ]);

        return parent::_prepareColumns();
    }

    /**
     * @inheritdoc
     */
    protected function _prepareMassaction()
    {
        $this->setMassactionIdField('entity_id');
        $this->getMassactionBlock()->setFormFieldName('products');
        $catalogId = (int) $this->getRequest()->getParam('entity_id');
        foreach (['add' => __('Add to Catalog'), 'remove' => __('Remove from Catalog')] as $change => $label) {
            $this->getMassactionBlock()->addItem($change, [
                'label' => $label,
                'url' => $this->getUrl('sharedcatalogs/manage/pick', ['entity_id' => $catalogId, 'change' => $change]),
            ]);
        }

        return $this;
    }

    /**
     * Filter listed.
     *
     * @param \Magento\Catalog\Model\ResourceModel\Product\Collection $collection
     * @param Column $column
     * @return void
     */
    public function filterListed($collection, Column $column): void
    {
        $value = $column->getFilter()->getValue();
        if (in_array($value, [null, ''], true)) {
            return;
        }
        $this->items->onlyListed($collection->getSelect(), (bool) $value);
    }

    /**
     * Group id.
     *
     * @return int
     */
    private function groupId(): int
    {
        $catalogId = (int) $this->getRequest()->getParam('entity_id');

        return (int) $this->finder->get($catalogId)['customer_group_id'];
    }
}
