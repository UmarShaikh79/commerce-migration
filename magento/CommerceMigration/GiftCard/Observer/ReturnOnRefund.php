<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Observer;

use CommerceMigration\GiftCard\Service\RedemptionService;
use CommerceMigration\GiftCard\Service\StoreCreditGateway;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Creditmemo;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The gift card part of a refund goes to store credit where the customer has it, otherwise back to the cards.
 */
class ReturnOnRefund implements ObserverInterface
{
    /** @var RedemptionService */
    private RedemptionService $redemption;

    /** @var StoreCreditGateway */
    private StoreCreditGateway $storeCredit;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param RedemptionService $redemption
     * @param StoreCreditGateway $storeCredit
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        RedemptionService $redemption,
        StoreCreditGateway $storeCredit,
        StoreManagerInterface $storeManager
    ) {
        $this->redemption = $redemption;
        $this->storeCredit = $storeCredit;
        $this->storeManager = $storeManager;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $creditmemo = $observer->getEvent()->getData('creditmemo');
        $base = (float) $creditmemo->getData('base_gift_cards_amount');
        if ($base <= 0) {
            return;
        }

        $order = $creditmemo->getOrder();
        $order->setData('base_gift_cards_refunded', (float) $order->getData('base_gift_cards_refunded') + $base);
        $amount = (float) $creditmemo->getData('gift_cards_amount');
        $order->setData('gift_cards_refunded', (float) $order->getData('gift_cards_refunded') + $amount);
        $this->closeWhenAllReturned($order);
        $this->send($creditmemo, $base, $amount);
    }

    /**
     * Send the return on refund.
     *
     * @param Creditmemo $creditmemo
     * @param float $base
     * @param float $amount
     * @return void
     */
    private function send(Creditmemo $creditmemo, float $base, float $amount): void
    {
        $order = $creditmemo->getOrder();
        $info = (string) __('Order #%1 refunded.', $order->getIncrementId());
        if ($this->sendToStoreCredit($order, $base, $info)) {
            $this->countAsStoreCredit($creditmemo, $base, $amount);

            return;
        }

        foreach ($this->redemption->giveBack($order, $base, $info, true) as $share) {
            $this->comment($order, 'We refunded %1 to Gift Card (%2)', $share->getAmount(), $share->getCode());
        }
    }

    /**
     * Send to store credit.
     *
     * @param Order $order
     * @param float $base
     * @param string $info
     * @return bool
     */
    private function sendToStoreCredit(Order $order, float $base, string $info): bool
    {
        if ($order->getCustomerIsGuest()) {
            return false;
        }

        if (!$order->getCustomerId()) {
            return false;
        }

        $websiteId = (int) $this->storeManager->getStore($order->getStoreId())->getWebsiteId();
        $customerId = (int) $order->getCustomerId();
        if (!$this->storeCredit->credit($customerId, $websiteId, $base, StoreCreditGateway::REFUNDED, $info)) {
            return false;
        }

        foreach ($this->redemption->release($order, $base) as $share) {
            $message = 'We refunded %1 to Store Credit from Gift Card (%2)';
            $this->comment($order, $message, $share->getAmount(), $share->getCode());
        }

        return true;
    }

    /**
     * The order and the credit memo show how much of the refund became store credit.
     *
     * @param Creditmemo $creditmemo
     * @param float $base
     * @param float $amount
     * @return void
     */
    private function countAsStoreCredit(Creditmemo $creditmemo, float $base, float $amount): void
    {
        $totals = ['bs_customer_bal_total_refunded' => $base, 'customer_bal_total_refunded' => $amount];
        foreach ([$creditmemo->getOrder(), $creditmemo] as $target) {
            foreach ($totals as $field => $value) {
                $target->setData($field, (float) $target->getData($field) + $value);
            }
        }
    }

    /**
     * Comment the return on refund.
     *
     * @param Order $order
     * @param string $message
     * @param float $amount
     * @param string $code
     * @return void
     */
    private function comment(Order $order, string $message, float $amount, string $code): void
    {
        $price = $order->getBaseCurrency()->formatTxt($amount);
        $order->addCommentToStatusHistory(__($message, $price, $code));
    }

    /**
     * Nothing is left to refund on an order that cards paid and that got all of it back.
     *
     * @param Order $order
     * @return void
     */
    private function closeWhenAllReturned(Order $order): void
    {
        $invoiced = (float) $order->getData('gift_cards_invoiced');
        if ($invoiced <= 0) {
            return;
        }

        if (abs($invoiced - (float) $order->getData('gift_cards_refunded')) >= 0.0001) {
            return;
        }

        if (abs((float) $order->getTotalPaid() - (float) $order->getTotalRefunded()) >= 0.0001) {
            return;
        }

        $order->setData('forced_can_creditmemo', false);
    }
}
