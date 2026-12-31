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

/**
 * Cancelling returns the points that were not invoiced.
 */
class ReturnOnCancel implements ObserverInterface
{
    /** @var \CommerceMigration\RewardPoints\Service\OrderService */
    private OrderService $orders;

    /**
     * Constructor.
     *
     * @param OrderService $orders
     */
    public function __construct(OrderService $orders)
    {
        $this->orders = $orders;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $order = $observer->getEvent()->getData('order');
        $base = (float) $order->getData('base_reward_currency_amount');
        if ($base <= 0) {
            return;
        }

        $share = 1 - (float) $order->getData('base_rwrd_crrncy_amt_invoiced') / $base;
        $points = (int) round($share * (int) $order->getData('reward_points_balance'));
        $comment = (string) __('Order #%1 canceled', $order->getIncrementId());
        $this->orders->giveBack($order, $points, PointsService::REVERTED, $comment);
    }
}
