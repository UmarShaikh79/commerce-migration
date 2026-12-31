<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Block\Adminhtml\Report;

use CommerceMigration\MultipleWishlist\Model\ResourceModel\Report\CollectionFactory;
use Magento\Backend\Block\Template\Context;
use Magento\Backend\Block\Widget\Grid\Extended;
use Magento\Backend\Helper\Data as BackendHelper;

/**
 * Reports > Customers > Wish Lists, with CSV and Excel export.
 */
class Grid extends Extended
{
    /** Cells that a spreadsheet would read as a formula get a quote in front. */
    private const FORMULA = ['=', '+', '-', '@'];

    private CollectionFactory $reports;

    public function __construct(
        Context $context,
        BackendHelper $backendHelper,
        CollectionFactory $reports,
        array $data = []
    ) {
        parent::__construct($context, $backendHelper, $data);
        $this->reports = $reports;
    }

    /**
     * @return void
     */
    protected function _construct()
    {
        parent::_construct();
        $this->setId('multipleWishlistReport');
        $this->setDefaultSort('added_at');
        $this->setDefaultDir('desc');
    }

    /**
     * @return $this
     */
    protected function _prepareCollection()
    {
        $this->setCollection($this->reports->create());

        return parent::_prepareCollection();
    }

    /**
     * @return $this
     */
    protected function _prepareColumns()
    {
        $columns = [
            'added_at' => ['Added', 'datetime'],
            'firstname' => ['First Name', 'text'],
            'lastname' => ['Last Name', 'text'],
            'email' => ['Email', 'text'],
            'list_name' => ['Wish List', 'text'],
            'sku' => ['SKU', 'text'],
            'qty' => ['Qty', 'number'],
            'description' => ['Comment', 'text'],
        ];
        foreach ($columns as $id => [$header, $type]) {
            $this->addColumn($id, ['header' => __($header), 'index' => $id, 'type' => $type]);
        }

        $this->addExportType('*/*/exportCsv', __('CSV'));
        $this->addExportType('*/*/exportExcel', __('Excel XML'));

        return parent::_prepareColumns();
    }

    /**
     * Guards the exported cells against being read as formulas.
     *
     * @return void
     */
    protected function _afterLoadCollection()
    {
        if (!$this->_isExport) {
            return;
        }

        foreach ($this->getCollection() as $item) {
            foreach (['firstname', 'lastname', 'email', 'list_name', 'sku', 'description'] as $field) {
                $value = (string) $item->getData($field);
                if (in_array(substr($value, 0, 1), self::FORMULA, true)) {
                    $item->setData($field, "'" . $value);
                }
            }
        }
    }
}
