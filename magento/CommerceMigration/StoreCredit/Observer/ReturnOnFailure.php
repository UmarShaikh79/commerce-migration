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
use Psr\Log\LoggerInterface;

/**
 * An order that was not placed returns the credit it took.
 */
class ReturnOnFailure implements ObserverInterface
{
    /** @var \CommerceMigration\StoreCredit\Service\RedemptionService */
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
        // One order in a normal checkout, a list when a several address checkout fails.
        $order = $observer->getEvent()->getData('order');
        $orders = $order ? [$order] : (array) $observer->getEvent()->getData('orders');
        foreach ($orders as $failed) {
            $this->giveBack($failed);
        }
    }

    /**
     * A stored order keeps its credit until it is canceled; one that was never stored gives it back.
     *
     * @param \Magento\Sales\Model\Order $order
     * @return void
     */
    private function giveBack($order): void
    {
        if ($order->getId()) {
            return;
        }

        if (!$order->getData('customer_balance_taken')) {
            return;
        }

        $order->setData('customer_balance_taken', false);

        try {
            $base = (float) $order->getData('base_customer_balance_amount');
            $info = (string) __('Order #%1 was not placed', $order->getIncrementId());
            $this->redemption->giveBack($order, $base, BalanceService::REVERTED, $info);
        } catch (\Exception $exception) {
            $message = 'Store credit not returned for order ' . $order->getIncrementId();
            $this->logger->critical($message . ': ' . $exception->getMessage(), ['exception' => $exception]);
        }
    }
}
