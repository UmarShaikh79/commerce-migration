<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Block;

use CommerceMigration\GiftWrapping\Service\TotalLines;
use Magento\Framework\DataObject;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Context;

/**
 * Adds wrapping and card rows to the totals of an order, invoice or credit memo.
 */
class Totals extends AbstractBlock
{
    /** @var TotalLines */
    private TotalLines $lines;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param TotalLines $lines
     * @param array $data
     */
    public function __construct(Context $context, TotalLines $lines, array $data = [])
    {
        parent::__construct($context, $data);
        $this->lines = $lines;
    }

    /**
     * Called by the parent totals block.
     *
     * @return $this
     */
    public function initTotals()
    {
        $parent = $this->getParentBlock();
        $source = $parent->getSource();
        foreach ($this->lines->rows($source, 'sales_display', (int) $source->getStoreId()) as $row) {
            $parent->addTotalBefore(new DataObject([
                'code' => $row['code'],
                'label' => $row['label'],
                'value' => $row['value'],
                'base_value' => $row['base'],
            ]), 'grand_total');
        }

        return $this;
    }
}
