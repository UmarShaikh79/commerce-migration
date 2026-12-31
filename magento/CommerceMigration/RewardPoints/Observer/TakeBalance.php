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

/**
 * Runs before the payment: not enough points stops the order, and nothing is charged.
 */
class TakeBalance implements ObserverInterface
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
        if ($this->orders->take($order)) {
            $order->setData('reward_points_taken', true);
        }
    }
}
