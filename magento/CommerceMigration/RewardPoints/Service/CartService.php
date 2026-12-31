<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Service;

use CommerceMigration\RewardPoints\Data\Rate;
use CommerceMigration\RewardPoints\Exception\BalanceException;
use CommerceMigration\RewardPoints\Model\Config;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Store\Model\StoreManagerInterface;

/**
 * What a cart's customer can pay with points, and the choice to do so.
 */
class CartService
{
    /** @var \CommerceMigration\RewardPoints\Model\Config */
    private Config $config;

    /** @var \CommerceMigration\RewardPoints\Service\PointsService */
    private PointsService $points;

    /** @var \CommerceMigration\RewardPoints\Service\RateService */
    private RateService $rates;

    /** @var \Magento\Quote\Api\CartRepositoryInterface */
    private CartRepositoryInterface $cartRepository;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param PointsService $points
     * @param RateService $rates
     * @param CartRepositoryInterface $cartRepository
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        Config $config,
        PointsService $points,
        RateService $rates,
        CartRepositoryInterface $cartRepository,
        StoreManagerInterface $storeManager
    ) {
        $this->config = $config;
        $this->points = $points;
        $this->rates = $rates;
        $this->cartRepository = $cartRepository;
        $this->storeManager = $storeManager;
    }

    /**
     * The customer's points that may be spent, 0 when they cannot.
     *
     * @param Quote $quote
     * @return int
     */
    public function points(Quote $quote): int
    {
        $customerId = (int) $quote->getCustomerId();
        $websiteId = $this->websiteId($quote);
        if ($customerId === 0) {
            return 0;
        }

        if (!$this->config->isEnabled($websiteId)) {
            return 0;
        }

        $points = $this->points->balance($customerId, $websiteId);

        return $points >= $this->config->number('general/min_points_balance', $websiteId) ? $points : 0;
    }

    /**
     * The rate that turns the customer's points into money.
     *
     * @param Quote $quote
     * @return Rate
     */
    public function rate(Quote $quote): Rate
    {
        return $this->rates->get($this->websiteId($quote), (int) $quote->getCustomerGroupId(), RateService::SPEND);
    }

    /**
     * What the points are worth in the base currency.
     *
     * @param Quote $quote
     * @return float
     */
    public function available(Quote $quote): float
    {
        return $this->rate($quote)->toAmount($this->points($quote));
    }

    /**
     * Use or stop using points.
     *
     * @param Quote $quote
     * @param bool $use
     * @return void
     * @throws BalanceException
     */
    public function toggle(Quote $quote, bool $use): void
    {
        if ($use) {
            if ($this->available($quote) <= 0) {
                throw new BalanceException(__('You have no reward points to use.'));
            }
        }

        $quote->setData('use_reward_points', (int) $use);
        $quote->getShippingAddress()->setCollectShippingRates(true);
        $quote->setTotalsCollectedFlag(false)->collectTotals();
        $this->cartRepository->save($quote);
    }

    /**
     * Website of the quote's store.
     *
     * @param Quote $quote
     * @return int
     */
    private function websiteId(Quote $quote): int
    {
        return (int) $this->storeManager->getStore($quote->getStoreId())->getWebsiteId();
    }
}
