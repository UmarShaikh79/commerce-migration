<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Block\Sales;

use Magento\Framework\DataObject;
use Magento\Framework\View\Element\Template;

/**
 * Adds the gift card line to the totals of an order, invoice or credit memo.
 */
class Totals extends Template
{
    /**
     * Magento calls this on the children of a totals block.
     *
     * @return $this
     */
    public function initTotals()
    {
        $parent = $this->getParentBlock();
        $source = $parent->getSource();
        $amount = (float) $source->getData('gift_cards_amount');
        if ($amount <= 0) {
            return $this;
        }

        $parent->addTotalBefore(new DataObject([
            'code' => 'giftcardaccount',
            'label' => __('Gift Card'),
            'value' => -$amount,
            'base_value' => -(float) $source->getData('base_gift_cards_amount'),
        ]), 'grand_total');

        return $this;
    }
}
