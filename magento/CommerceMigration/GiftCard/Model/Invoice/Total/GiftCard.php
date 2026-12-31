<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Invoice\Total;

use Magento\Sales\Model\Order\Invoice;
use Magento\Sales\Model\Order\Invoice\Total\AbstractTotal;

/**
 * An invoice carries the part of the gift card payment that no earlier invoice has.
 */
class GiftCard extends AbstractTotal
{
    /**
     * @inheritdoc
     */
    public function collect(Invoice $invoice)
    {
        $order = $invoice->getOrder();
        $baseLeft = (float) $order->getData('base_gift_cards_amount')
            - (float) $order->getData('base_gift_cards_invoiced');
        $left = (float) $order->getData('gift_cards_amount')
            - (float) $order->getData('gift_cards_invoiced');
        $base = round(min(max(0.0, $baseLeft), (float) $invoice->getBaseGrandTotal()), 4);
        if ($base <= 0) {
            $invoice->setData('base_gift_cards_amount', 0);
            $invoice->setData('gift_cards_amount', 0);

            return $this;
        }

        $amount = round(min(max(0.0, $left), (float) $invoice->getGrandTotal()), 4);
        $invoice->setData('base_gift_cards_amount', $base);
        $invoice->setData('gift_cards_amount', $amount);
        $invoice->setBaseGrandTotal(round((float) $invoice->getBaseGrandTotal() - $base, 4));
        $invoice->setGrandTotal(round((float) $invoice->getGrandTotal() - $amount, 4));

        return $this;
    }
}
