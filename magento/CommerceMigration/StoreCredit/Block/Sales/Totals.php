<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Block\Sales;

use Magento\Framework\DataObject;
use Magento\Sales\Model\Order\Creditmemo;
use Magento\Framework\View\Element\Template;

/**
 * Adds the store credit line to the totals of orders, invoices and credit memos.
 */
class Totals extends Template
{
    /**
     * Init totals.
     *
     * @return $this
     */
    public function initTotals()
    {
        $parent = $this->getParentBlock();
        $source = $parent->getSource();
        $this->addRefunded($source);
        $amount = (float) $source->getData('customer_balance_amount');
        if ($amount <= 0) {
            return $this;
        }

        $total = new DataObject([
            'code' => 'customerbalance',
            'label' => __('Store Credit'),
            'value' => -$amount,
            'base_value' => -(float) $source->getData('base_customer_balance_amount'),
        ]);
        // Below the tax row, as on Commerce; where there is none yet, just above the grand total.
        if ($parent->getTotal('tax')) {
            $parent->addTotal($total, 'tax');

            return $this;
        }

        $parent->addTotalBefore($total, 'grand_total');

        return $this;
    }

    /**
     * What a credit memo gave back as store credit.
     *
     * @param \Magento\Framework\DataObject $source
     * @return void
     */
    private function addRefunded($source): void
    {
        $refunded = (float) $source->getData('customer_bal_total_refunded');
        if (!$source instanceof Creditmemo) {
            return;
        }

        if ($refunded <= 0) {
            return;
        }

        $this->getParentBlock()->addTotal(new DataObject([
            'code' => 'customerbalance_refunded',
            'label' => __('Refunded to Store Credit'),
            'value' => $refunded,
            'base_value' => (float) $source->getData('bs_customer_bal_total_refunded'),
            'area' => 'footer',
            'strong' => true,
        ]), 'last');
    }
}
