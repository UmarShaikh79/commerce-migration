<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Observer;

use CommerceMigration\GiftCard\Service\RedemptionService;
use Psr\Log\LoggerInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * An order that could not be placed gives the money back.
 */
class ReturnOnFailure implements ObserverInterface
{
    /** @var \CommerceMigration\GiftCard\Service\RedemptionService */
    private RedemptionService $redemption;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param RedemptionService $redemption
     * @param LoggerInterface $logger
     */
    public function __construct(RedemptionService $redemption, LoggerInterface $logger)
    {
        $this->redemption = $redemption;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getData('order');
        $orders = $order ? [$order] : (array) $observer->getEvent()->getData('orders');
        foreach ($orders as $failed) {
            $this->giveBack($failed);
        }
    }

    /**
     * A stored order keeps its money on the card; an order that was never stored gives it back.
     *
     * @param \Magento\Sales\Model\Order $order
     * @return void
     */
    private function giveBack($order): void
    {
        if ($order->getId()) {
            return;
        }

        if (!$order->getData('gift_cards_taken')) {
            return;
        }

        $order->setData('gift_cards_taken', false);

        try {
            $amount = (float) $order->getData('base_gift_cards_amount');
            $info = (string) __('Order #%1 was not placed.', $order->getIncrementId());
            $this->redemption->giveBack($order, $amount, $info);
        } catch (\Exception $exception) {
            $message = 'Gift card balance not returned for order ' . $order->getIncrementId();
            $this->logger->critical($message . ': ' . $exception->getMessage(), ['exception' => $exception]);
        }
    }
}
