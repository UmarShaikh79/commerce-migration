<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Creditmemo\Total;

use Magento\Sales\Model\Order\Creditmemo;
use Magento\Sales\Model\Order\Creditmemo\Total\AbstractTotal;

/**
 * A refund goes back to the gift card first, up to what was invoiced from it and not yet refunded.
 */
class GiftCard extends AbstractTotal
{
    /**
     * @inheritdoc
     */
    public function collect(Creditmemo $creditmemo)
    {
        $order = $creditmemo->getOrder();
        $baseLeft = (float) $order->getData('base_gift_cards_invoiced')
            - (float) $order->getData('base_gift_cards_refunded');
        $left = (float) $order->getData('gift_cards_invoiced')
            - (float) $order->getData('gift_cards_refunded');
        $base = round(min(max(0.0, $baseLeft), (float) $creditmemo->getBaseGrandTotal()), 4);
        if ($base <= 0) {
            $creditmemo->setData('base_gift_cards_amount', 0);
            $creditmemo->setData('gift_cards_amount', 0);

            return $this;
        }

        $amount = round(min(max(0.0, $left), (float) $creditmemo->getGrandTotal()), 4);
        $creditmemo->setData('base_gift_cards_amount', $base);
        $creditmemo->setData('gift_cards_amount', $amount);
        // A refund that only returns gift card money has no other total.
        $creditmemo->setAllowZeroGrandTotal(true);
        $creditmemo->setBaseGrandTotal(round((float) $creditmemo->getBaseGrandTotal() - $base, 4));
        $creditmemo->setGrandTotal(round((float) $creditmemo->getGrandTotal() - $amount, 4));

        return $this;
    }
}
