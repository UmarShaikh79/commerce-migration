<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Observer;

use CommerceMigration\CompanyCredit\Model\Payment\CompanyCredit;
use CommerceMigration\CompanyCredit\Service\OrderCreditService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface;

/**
 * An order that was not placed returns what it took.
 */
class ReturnOnFailure implements ObserverInterface
{
    /** @var \CommerceMigration\CompanyCredit\Service\OrderCreditService */
    private OrderCreditService $orders;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param OrderCreditService $orders
     * @param LoggerInterface $logger
     */
    public function __construct(
        OrderCreditService $orders,
        LoggerInterface $logger
    ) {
        $this->orders = $orders;
        $this->logger = $logger;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getData('order');
        if (!$order->getData('company_credit_taken')) {
            return;
        }

        try {
            $this->orders->revert($order);
        } catch (\Exception $exception) {
            $message = 'Company credit not returned for order ' . $order->getIncrementId();
            $this->logger->critical($message . ': ' . $exception->getMessage(), ['exception' => $exception]);
        }
    }
}
