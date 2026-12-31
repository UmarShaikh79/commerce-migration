<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Observer;

use CommerceMigration\CustomerAttributes\Service\OrderValueService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface;

/**
 * Copies the values to a new order. A failure never stops the order.
 */
class SaveOrderValues implements ObserverInterface
{
    /** @var OrderValueService */
    private OrderValueService $service;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param OrderValueService $service
     * @param LoggerInterface $logger
     */
    public function __construct(OrderValueService $service, LoggerInterface $logger)
    {
        $this->service = $service;
        $this->logger = $logger;
    }

    /**
     * After an order is placed.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getData('order');
        try {
            $this->service->copy($order, $observer->getEvent()->getData('quote'));
        } catch (\Exception $exception) {
            $message = 'Customer attributes not copied to order ' . $order->getIncrementId();
            $this->logger->error($message . ': ' . $exception->getMessage(), ['exception' => $exception]);
        }
    }
}
