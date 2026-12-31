<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Observer;

use CommerceMigration\RewardPoints\Service\OrderService;
use CommerceMigration\RewardPoints\Service\PointsService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface;

/**
 * An order that was not placed returns the points it took.
 */
class ReturnOnFailure implements ObserverInterface
{
    /** @var \CommerceMigration\RewardPoints\Service\OrderService */
    private OrderService $orders;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param OrderService $orders
     * @param LoggerInterface $logger
     */
    public function __construct(OrderService $orders, LoggerInterface $logger)
    {
        $this->orders = $orders;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        // One order in a normal checkout, a list when a several address checkout fails.
        $order = $observer->getEvent()->getData('order');
        $orders = $order ? [$order] : (array) $observer->getEvent()->getData('orders');
        foreach ($orders as $failed) {
            $this->giveBack($failed);
        }
    }

    /**
     * An order that was saved keeps its points; canceling it returns them.
     *
     * @param \Magento\Sales\Model\Order $order
     * @return void
     */
    private function giveBack($order): void
    {
        if ($order->getId()) {
            return;
        }

        if (!$order->getData('reward_points_taken')) {
            return;
        }

        $order->setData('reward_points_taken', false);
        try {
            $points = (int) $order->getData('reward_points_balance');
            $comment = (string) __('Order #%1 was not placed', $order->getIncrementId());
            $this->orders->giveBack($order, $points, PointsService::REVERTED, $comment);
        } catch (\Exception $exception) {
            $message = 'Reward points not returned for order ' . $order->getIncrementId();
            $this->logger->critical($message . ': ' . $exception->getMessage(), ['exception' => $exception]);
        }
    }
}
