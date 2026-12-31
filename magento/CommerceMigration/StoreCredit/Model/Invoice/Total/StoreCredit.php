<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Model\Invoice\Total;

use Magento\Sales\Model\Order\Invoice;
use Magento\Sales\Model\Order\Invoice\Total\AbstractTotal;

/**
 * An invoice takes the part of the order's store credit that no earlier invoice took.
 */
class StoreCredit extends AbstractTotal
{
    /**
     * @inheritdoc
     */
    public function collect(Invoice $invoice)
    {
        $order = $invoice->getOrder();
        $baseLeft = (float) $order->getData('base_customer_balance_amount')
            - (float) $order->getData('base_customer_balance_invoiced');
        $left = (float) $order->getData('customer_balance_amount')
            - (float) $order->getData('customer_balance_invoiced');
        $base = round(min(max(0.0, $baseLeft), (float) $invoice->getBaseGrandTotal()), 4);
        $amount = $base > 0 ? round(min(max(0.0, $left), (float) $invoice->getGrandTotal()), 4) : 0.0;
        $invoice->setData('base_customer_balance_amount', max(0.0, $base));
        $invoice->setData('customer_balance_amount', $amount);
        if ($base <= 0) {
            return $this;
        }

        $invoice->setBaseGrandTotal(round((float) $invoice->getBaseGrandTotal() - $base, 4));
        $invoice->setGrandTotal(round((float) $invoice->getGrandTotal() - $amount, 4));

        return $this;
    }
}
