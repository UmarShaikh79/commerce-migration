<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Observer;

use CommerceMigration\RewardPoints\Service\OrderService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface;

/**
 * An order earns its points when it is fully paid.
 */
class EarnOnPayment implements ObserverInterface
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
        $order = $observer->getEvent()->getData('invoice')->getOrder();
        if ((float) $order->getBaseTotalDue() > 0.0001) {
            return;
        }

        try {
            $this->orders->earn($order);
        } catch (\Exception $exception) {
            $message = 'Reward points not added for order ' . $order->getIncrementId();
            $this->logger->error($message . ': ' . $exception->getMessage(), ['exception' => $exception]);
        }
    }
}
