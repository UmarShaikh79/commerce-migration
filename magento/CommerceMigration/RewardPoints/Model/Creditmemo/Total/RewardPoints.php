<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Model\Creditmemo\Total;

use Magento\Sales\Model\Order\Creditmemo;
use Magento\Sales\Model\Order\Creditmemo\Total\AbstractTotal;

/**
 * A credit memo gives the points part back first; only the rest goes to the payment method.
 */
class RewardPoints extends AbstractTotal
{
    /**
     * @inheritdoc
     */
    public function collect(Creditmemo $creditmemo)
    {
        $order = $creditmemo->getOrder();
        $baseLeft = (float) $order->getData('base_rwrd_crrncy_amt_invoiced')
            - (float) $order->getData('base_rwrd_crrncy_amnt_refnded');
        $left = (float) $order->getData('rwrd_currency_amount_invoiced')
            - (float) $order->getData('rwrd_crrncy_amnt_refunded');
        $base = round(min(max(0.0, $baseLeft), (float) $creditmemo->getBaseGrandTotal()), 4);
        $amount = $base > 0 ? round(min(max(0.0, $left), (float) $creditmemo->getGrandTotal()), 4) : 0.0;
        $ordered = (float) $order->getData('base_reward_currency_amount');
        $share = $base > 0 && $ordered > 0 ? $base / $ordered : 0.0;
        $points = (int) round($share * (int) $order->getData('reward_points_balance'));
        $creditmemo->setData('base_reward_currency_amount', max(0.0, $base));
        $creditmemo->setData('reward_currency_amount', $amount);
        $creditmemo->setData('reward_points_balance', $points);
        if ($base <= 0) {
            return $this;
        }

        $creditmemo->setBaseGrandTotal(round((float) $creditmemo->getBaseGrandTotal() - $base, 4));
        $creditmemo->setGrandTotal(round((float) $creditmemo->getGrandTotal() - $amount, 4));

        $creditmemo->setAllowZeroGrandTotal(true);

        return $this;
    }
}
