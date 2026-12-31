<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Block\Sales;

use Magento\Framework\DataObject;
use Magento\Framework\View\Element\Template;

/**
 * Adds the reward points line to the totals of orders, invoices and credit memos.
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
        $amount = (float) $source->getData('reward_currency_amount');
        if ($amount <= 0) {
            return $this;
        }

        $parent->addTotalBefore(new DataObject([
            'code' => 'reward',
            'label' => __('Reward Points'),
            'value' => -$amount,
            'base_value' => -(float) $source->getData('base_reward_currency_amount'),
        ]), 'grand_total');

        return $this;
    }
}
