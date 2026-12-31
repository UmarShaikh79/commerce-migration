<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Block\Adminhtml;

use CommerceMigration\NegotiableQuote\Model\ResourceModel\GridCollectionFactory;
use CommerceMigration\NegotiableQuote\Model\Status;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Grid\Extended;
use Magento\Backend\Helper\Data;
use Magento\Framework\DataObject;

/**
 * The admin grid of quotes.
 */
class QuoteGrid extends Extended
{
    /** @var GridCollectionFactory */
    private GridCollectionFactory $collections;

    /** @var Status */
    private Status $status;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Data $backendHelper
     * @param GridCollectionFactory $collections
     * @param Status $status
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        Data $backendHelper,
        GridCollectionFactory $collections,
        Status $status,
        array $data = []
    ) {
        $this->collections = $collections;
        $this->status = $status;
        parent::__construct($context, $backendHelper, $data);
    }

    /**
     * Construct the quote grid.
     *
     * @return void
     */
    protected function _construct()
    {
        parent::_construct();
        $this->setId('negotiable_quotes');
        $this->setDefaultSort('entity_id');
        $this->setDefaultDir('desc');
        $this->setUseAjax(true);
        $this->setSaveParametersInSession(true);
    }

    /**
     * Prepare collection.
     *
     * @return $this
     */
    protected function _prepareCollection()
    {
        $this->setCollection($this->collections->create());

        return parent::_prepareCollection();
    }

    /**
     * Prepare columns.
     *
     * @return $this
     */
    protected function _prepareColumns()
    {
        $options = [];
        foreach (Status::ALL as $code) {
            $options[$code] = $this->status->label($code, true);
        }

        $text = [
            'entity_id' => __('ID'),
            'quote_name' => __('Quote'),
            'company_name' => __('Company'),
            'submitted_by' => __('Buyer'),
            'sales_rep' => __('Sales Representative'),
            'created_at' => __('Created'),
            'updated_at' => __('Updated'),
            'base_grand_total' => __('Total'),
            'base_negotiated_grand_total' => __('Offered Total'),
        ];
        foreach ($text as $column => $header) {
            $this->addColumn($column, ['header' => $header, 'index' => $column]);
        }

        $this->addColumn('status', [
            'header' => __('Status'),
            'index' => 'status',
            'type' => 'options',
            'options' => $options,
        ]);

        return parent::_prepareColumns();
    }

    /**
     * Get grid url.
     *
     * @return string
     */
    public function getGridUrl()
    {
        return $this->getUrl('quoteadmin/manage/index', ['isAjax' => true]);
    }

    /**
     * Get row url.
     *
     * @param DataObject $row
     * @return string
     */
    public function getRowUrl($row)
    {
        return $this->getUrl('quoteadmin/manage/view', ['id' => $row->getData('entity_id')]);
    }
}
