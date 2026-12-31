<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Plugin;

use Magento\Sales\Api\Data\OrderExtensionFactory;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderSearchResultInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

/**
 * Shows the reward points of an order in the API.
 */
class ShowOrderAmounts
{
    /** @var OrderExtensionFactory */
    private OrderExtensionFactory $factory;

    /**
     * Constructor.
     *
     * @param OrderExtensionFactory $factory
     */
    public function __construct(OrderExtensionFactory $factory)
    {
        $this->factory = $factory;
    }

    /**
     * Runs after get().
     *
     * @param OrderRepositoryInterface $subject
     * @param OrderInterface $result
     * @return OrderInterface
     */
    public function afterGet(OrderRepositoryInterface $subject, OrderInterface $result)
    {
        $this->attach($result);

        return $result;
    }

    /**
     * Runs after getList().
     *
     * @param OrderRepositoryInterface $subject
     * @param OrderSearchResultInterface $result
     * @return OrderSearchResultInterface
     */
    public function afterGetList(OrderRepositoryInterface $subject, OrderSearchResultInterface $result)
    {
        foreach ($result->getItems() as $item) {
            $this->attach($item);
        }

        return $result;
    }

    /**
     * Attach the show order amounts.
     *
     * @param OrderInterface $order
     * @return void
     */
    private function attach(OrderInterface $order): void
    {
        $extension = $order->getExtensionAttributes() ?: $this->factory->create();
        $extension->setRewardPointsBalance((int) $order->getData('reward_points_balance'));
        $extension->setRewardCurrencyAmount((float) $order->getData('reward_currency_amount'));
        $extension->setBaseRewardCurrencyAmount((float) $order->getData('base_reward_currency_amount'));
        $order->setExtensionAttributes($extension);
    }
}
