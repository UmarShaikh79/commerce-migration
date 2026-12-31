<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Observer;

use CommerceMigration\StoreCredit\Service\BalanceService;
use CommerceMigration\StoreCredit\Service\RedemptionService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * A credit memo returns its store credit part, in the same transaction as the refund.
 */
class ReturnOnRefund implements ObserverInterface
{
    /** @var \CommerceMigration\StoreCredit\Service\RedemptionService */
    private RedemptionService $redemption;

    /**
     * Constructor.
     *
     * @param RedemptionService $redemption
     */
    public function __construct(RedemptionService $redemption)
    {
        $this->redemption = $redemption;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $creditmemo = $observer->getEvent()->getData('creditmemo');
        $base = (float) $creditmemo->getData('base_customer_balance_amount');
        if ($base <= 0) {
            return;
        }

        $amount = (float) $creditmemo->getData('customer_balance_amount');
        $order = $creditmemo->getOrder();
        foreach (['customer_balance_refunded', 'customer_bal_total_refunded'] as $field) {
            $order->setData($field, (float) $order->getData($field) + $amount);
        }

        foreach (['base_customer_balance_refunded', 'bs_customer_bal_total_refunded'] as $field) {
            $order->setData($field, (float) $order->getData($field) + $base);
        }

        $totals = ['bs_customer_bal_total_refunded' => $base, 'customer_bal_total_refunded' => $amount];
        foreach ($totals as $field => $value) {
            $creditmemo->setData($field, (float) $creditmemo->getData($field) + $value);
        }
        $this->closeWhenAllReturned($order);
        $info = (string) __('Order #%1 refunded', $order->getIncrementId());
        $this->redemption->giveBack($order, $base, BalanceService::REFUNDED, $info);
    }

    /**
     * Nothing is left to refund on an order that store credit alone paid, once it has all of it back.
     *
     * @param \Magento\Sales\Model\Order $order
     * @return void
     */
    private function closeWhenAllReturned($order): void
    {
        $invoiced = (float) $order->getData('customer_balance_invoiced');
        if (abs($invoiced - (float) $order->getData('customer_balance_refunded')) >= 0.0001) {
            return;
        }

        // An order with money paid on it keeps its status, as on Commerce.
        if ((float) $order->getTotalPaid() >= 0.0001) {
            return;
        }

        $order->setData('forced_can_creditmemo', false);
    }
}
