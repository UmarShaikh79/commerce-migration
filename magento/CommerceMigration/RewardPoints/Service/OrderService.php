<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Service;

use CommerceMigration\RewardPoints\Data\Change;
use CommerceMigration\RewardPoints\Exception\BalanceException;
use CommerceMigration\RewardPoints\Model\Config;
use Magento\Sales\Model\Order;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Tax\Model\Config as TaxConfig;

/**
 * Points an order spends, gives back and earns.
 */
class OrderService
{
    /** @var \CommerceMigration\RewardPoints\Service\PointsService */
    private PointsService $points;

    /** @var \CommerceMigration\RewardPoints\Service\RateService */
    private RateService $rates;

    /** @var \CommerceMigration\RewardPoints\Model\Config */
    private Config $config;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var \CommerceMigration\RewardPoints\Service\AwardService */
    private AwardService $awards;

    /** @var \Magento\Tax\Model\Config */
    private TaxConfig $taxConfig;

    /**
     * Constructor.
     *
     * @param PointsService $points
     * @param RateService $rates
     * @param Config $config
     * @param StoreManagerInterface $storeManager
     * @param AwardService $awards
     * @param TaxConfig $taxConfig
     */
    public function __construct(
        PointsService $points,
        RateService $rates,
        Config $config,
        StoreManagerInterface $storeManager,
        AwardService $awards,
        TaxConfig $taxConfig
    ) {
        $this->points = $points;
        $this->rates = $rates;
        $this->config = $config;
        $this->storeManager = $storeManager;
        $this->awards = $awards;
        $this->taxConfig = $taxConfig;
    }

    /**
     * Take the points an order pays with.
     *
     * @param Order $order
     * @return bool Whether anything was taken.
     * @throws BalanceException
     */
    public function take(Order $order): bool
    {
        $points = (int) $order->getData('reward_points_balance');
        if ($points <= 0) {
            return false;
        }

        if (!$order->getCustomerId()) {
            throw new BalanceException(__('Sign in to pay with reward points.'));
        }

        $comment = (string) __('Order #%1', $order->getIncrementId());
        $number = (string) $order->getIncrementId();
        $this->change($order, new Change(-$points, PointsService::SPENT, $comment, null, 0.0, $number));

        return true;
    }

    /**
     * Give spent points back.
     *
     * @param Order $order
     * @param int $points
     * @param int $action
     * @param string $comment
     * @return void
     * @throws BalanceException
     */
    public function giveBack(Order $order, int $points, int $action, string $comment): void
    {
        if ($points <= 0) {
            return;
        }

        if (!$order->getCustomerId()) {
            return;
        }

        $this->change($order, new Change(
            $points,
            $action,
            $comment,
            (int) $order->getEntityId(),
            0.0,
            (string) $order->getIncrementId()
        ));
    }

    /**
     * Points for a paid order. Once.
     *
     * @param Order $order
     * @return void
     */
    public function earn(Order $order): void
    {
        $websiteId = $this->websiteId($order);
        $customerId = (int) $order->getCustomerId();
        if ($customerId === 0) {
            return;
        }

        if (!$this->config->isEnabled($websiteId)) {
            return;
        }

        if ($this->config->number('points/order', $websiteId) !== 1) {
            return;
        }

        $rate = $this->rates->get($websiteId, (int) $order->getCustomerGroupId(), RateService::EARN);
        $added = $this->awards->award($customerId, $websiteId, new Change(
            $rate->earned($this->rewardedAmount($order)),
            PointsService::ORDER,
            (string) __('Order #%1', $order->getIncrementId()),
            (int) $order->getEntityId(),
            0.0,
            (string) $order->getIncrementId(),
            ['rate' => [
                'points' => $rate->getPoints(),
                'currency_amount' => $rate->getAmount(),
                'direction' => RateService::EARN,
            ]]
        ));
        if ($added > 0) {
            $order->addCommentToStatusHistory((string) __('The customer earned %1 points for this order.', $added))
                ->save();
        }
    }

    /**
     * The money spent on goods: without shipping and tax. With prices that include tax, only shipping is left out.
     *
     * @param Order $order
     * @return float
     */
    private function rewardedAmount(Order $order): float
    {
        $amount = (float) $order->getBaseGrandTotal();
        $amount -= $this->taxConfig->priceIncludesTax($order->getStoreId())
            ? (float) $order->getBaseShippingInclTax()
            : (float) $order->getBaseShippingAmount() + (float) $order->getBaseTaxAmount();

        return max(0.0, $amount);
    }

    /**
     * Change the balance on the order's website.
     *
     * @param Order $order
     * @param Change $change
     * @return void
     * @throws BalanceException
     */
    private function change(Order $order, Change $change): void
    {
        $this->points->change((int) $order->getCustomerId(), $this->websiteId($order), $change);
    }

    /**
     * Website of the order.
     *
     * @param Order $order
     * @return int
     */
    private function websiteId(Order $order): int
    {
        return (int) $this->storeManager->getStore($order->getStoreId())->getWebsiteId();
    }
}
