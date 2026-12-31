<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Model\Creditmemo\Total;

use Magento\Sales\Model\Order\Creditmemo;
use Magento\Sales\Model\Order\Creditmemo\Total\AbstractTotal;

/**
 * A credit memo returns the store credit part first; only the rest goes back to the payment method.
 */
class StoreCredit extends AbstractTotal
{
    /**
     * @inheritdoc
     */
    public function collect(Creditmemo $creditmemo)
    {
        $order = $creditmemo->getOrder();
        $baseLeft = (float) $order->getData('base_customer_balance_invoiced')
            - (float) $order->getData('base_customer_balance_refunded');
        $left = (float) $order->getData('customer_balance_invoiced')
            - (float) $order->getData('customer_balance_refunded');
        $base = round(min(max(0.0, $baseLeft), (float) $creditmemo->getBaseGrandTotal()), 4);
        $amount = $base > 0 ? round(min(max(0.0, $left), (float) $creditmemo->getGrandTotal()), 4) : 0.0;
        $creditmemo->setData('base_customer_balance_amount', max(0.0, $base));
        $creditmemo->setData('customer_balance_amount', $amount);
        if ($base <= 0) {
            return $this;
        }

        $creditmemo->setBaseGrandTotal(round((float) $creditmemo->getBaseGrandTotal() - $base, 4));
        $creditmemo->setGrandTotal(round((float) $creditmemo->getGrandTotal() - $amount, 4));
        $creditmemo->setAllowZeroGrandTotal(true);

        return $this;
    }
}
