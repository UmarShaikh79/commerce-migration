<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Model\Invoice\Total;

use Magento\Sales\Model\Order\Invoice;
use Magento\Sales\Model\Order\Invoice\Total\AbstractTotal;

/**
 * An invoice takes the part of the points payment that no earlier invoice took.
 */
class RewardPoints extends AbstractTotal
{
    /**
     * @inheritdoc
     */
    public function collect(Invoice $invoice)
    {
        $order = $invoice->getOrder();
        $baseLeft = (float) $order->getData('base_reward_currency_amount')
            - (float) $order->getData('base_rwrd_crrncy_amt_invoiced');
        $left = (float) $order->getData('reward_currency_amount')
            - (float) $order->getData('rwrd_currency_amount_invoiced');
        $base = round(min(max(0.0, $baseLeft), (float) $invoice->getBaseGrandTotal()), 4);
        $amount = $base > 0 ? round(min(max(0.0, $left), (float) $invoice->getGrandTotal()), 4) : 0.0;
        $ordered = (float) $order->getData('base_reward_currency_amount');
        $share = $base > 0 && $ordered > 0 ? $base / $ordered : 0.0;
        $points = (int) round($share * (int) $order->getData('reward_points_balance'));
        $invoice->setData('base_reward_currency_amount', max(0.0, $base));
        $invoice->setData('reward_currency_amount', $amount);
        $invoice->setData('reward_points_balance', $points);
        if ($base <= 0) {
            return $this;
        }

        $invoice->setBaseGrandTotal(round((float) $invoice->getBaseGrandTotal() - $base, 4));
        $invoice->setGrandTotal(round((float) $invoice->getGrandTotal() - $amount, 4));

        return $this;
    }
}
