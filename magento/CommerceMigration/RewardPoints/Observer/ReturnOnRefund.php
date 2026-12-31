<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Observer;

use CommerceMigration\RewardPoints\Model\Config;
use CommerceMigration\RewardPoints\Service\OrderService;
use CommerceMigration\RewardPoints\Service\PointsService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * A credit memo returns the points it pays back, in the same transaction as the refund.
 */
class ReturnOnRefund implements ObserverInterface
{
    /** @var \CommerceMigration\RewardPoints\Service\OrderService */
    private OrderService $orders;

    /** @var \CommerceMigration\RewardPoints\Model\Config */
    private Config $config;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param OrderService $orders
     * @param Config $config
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(OrderService $orders, Config $config, StoreManagerInterface $storeManager)
    {
        $this->orders = $orders;
        $this->config = $config;
        $this->storeManager = $storeManager;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $creditmemo = $observer->getEvent()->getData('creditmemo');
        $order = $creditmemo->getOrder();
        $base = (float) $creditmemo->getData('base_reward_currency_amount');
        if ($base > 0) {
            $amount = (float) $creditmemo->getData('reward_currency_amount');
            $points = $this->pointsToReturn($creditmemo);
            $refunded = (float) $order->getData('rwrd_crrncy_amnt_refunded');
            $order->setData('rwrd_crrncy_amnt_refunded', $refunded + $amount);
            $baseRefunded = (float) $order->getData('base_rwrd_crrncy_amnt_refnded');
            $order->setData('base_rwrd_crrncy_amnt_refnded', $baseRefunded + $base);
            $returned = (int) $order->getData('reward_points_balance_refund');
            $order->setData('reward_points_balance_refund', $returned + $points);
            $creditmemo->setData('reward_points_balance_refund', $points);
            $comment = (string) __('Order #%1 refunded', $order->getIncrementId());
            $this->orders->giveBack($order, $points, PointsService::RETURNED, $comment);
        }
    }

    /**
     * All that was spent, unless the admin chose less. A refund made by a payment service follows the setting.
     *
     * @param \Magento\Sales\Model\Order\Creditmemo $creditmemo
     * @return int
     */
    private function pointsToReturn($creditmemo): int
    {
        $spent = (int) $creditmemo->getData('reward_points_balance');
        $chosen = $creditmemo->getData('commerce_refund_points');
        if ($chosen !== null) {
            return min($spent, (int) $chosen);
        }

        $websiteId = (int) $this->storeManager->getStore($creditmemo->getStoreId())->getWebsiteId();
        if (!$creditmemo->getAutomaticallyCreated()) {
            return $spent;
        }

        if ($this->config->number('general/refund_automatically', $websiteId) === 1) {
            return $spent;
        }

        return 0;
    }
}
