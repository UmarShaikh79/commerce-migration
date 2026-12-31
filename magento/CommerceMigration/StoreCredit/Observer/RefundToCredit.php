<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Observer;

use CommerceMigration\StoreCredit\Exception\BalanceException;
use CommerceMigration\StoreCredit\Service\BalanceService;
use CommerceMigration\StoreCredit\Service\RedemptionService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Puts an offline refund on the customer's store credit.
 */
class RefundToCredit implements ObserverInterface
{
    /** @var \CommerceMigration\StoreCredit\Service\RedemptionService */
    private RedemptionService $redemption;

    /**
     * Constructor.
     *
     * @param RedemptionService $redemption
     */
    public function __construct(
        RedemptionService $redemption
    ) {
        $this->redemption = $redemption;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $creditmemo = $observer->getEvent()->getData('creditmemo');
        if (!$creditmemo->getData('commerce_refund_to_credit')) {
            return;
        }

        $base = $this->moneyPart($creditmemo);
        if ($base <= 0) {
            return;
        }

        $order = $creditmemo->getOrder();
        if ($creditmemo->getDoTransaction()) {
            throw new BalanceException(__('Use "Refund Offline" when the money goes to store credit.'));
        }

        if (!$order->getCustomerId()) {
            throw new BalanceException(__('A guest order cannot be refunded to store credit.'));
        }

        $amount = $base < (float) $creditmemo->getBaseGrandTotal()
            ? round($base * (float) $order->getBaseToOrderRate(), 4)
            : (float) $creditmemo->getGrandTotal();
        $totals = ['bs_customer_bal_total_refunded' => $base, 'customer_bal_total_refunded' => $amount];
        foreach ($totals as $field => $value) {
            $order->setData($field, (float) $order->getData($field) + $value);
            $creditmemo->setData($field, (float) $creditmemo->getData($field) + $value);
        }

        $info = (string) __('Order #%1 refunded to store credit', $order->getIncrementId());
        $this->redemption->giveBack($order, $base, BalanceService::REFUNDED, $info);
    }

    /**
     * How much of the money refund goes to store credit, in base currency.
     *
     * The typed amount includes the used store credit, which goes back anyway.
     *
     * @param \Magento\Sales\Model\Order\Creditmemo $creditmemo
     * @return float
     */
    private function moneyPart($creditmemo): float
    {
        $all = (float) $creditmemo->getBaseGrandTotal();
        $typed = $creditmemo->getData('commerce_store_credit_amount');
        if ($typed === null) {
            return $all;
        }

        $used = (float) $creditmemo->getData('base_customer_balance_amount');

        return round(min(max(0.0, (float) $typed - $used), $all), 4);
    }
}
