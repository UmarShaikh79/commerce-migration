<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Observer;

use CommerceMigration\RewardPoints\Service\PromotionService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface;

/**
 * Gives the points of the cart price rules an order used.
 */
class EarnPromotion implements ObserverInterface
{
    /** @var PromotionService */
    private PromotionService $promotions;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param PromotionService $promotions
     * @param LoggerInterface $logger
     */
    public function __construct(PromotionService $promotions, LoggerInterface $logger)
    {
        $this->promotions = $promotions;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $orders = $observer->getEvent()->getData('orders') ?: [$observer->getEvent()->getData('order')];
        foreach (array_filter($orders) as $order) {
            try {
                $this->promotions->award($order);
            } catch (\Exception $exception) {
                $message = 'Reward points not added for order ' . $order->getIncrementId();
                $this->logger->error($message . ': ' . $exception->getMessage(), ['exception' => $exception]);
            }
        }
    }
}
