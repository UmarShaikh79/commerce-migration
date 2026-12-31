<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Block\Account;

use CommerceMigration\RewardPoints\Mapper\HistoryMessageMapper;
use CommerceMigration\RewardPoints\Model\Config;
use CommerceMigration\RewardPoints\Model\ResourceModel\Points;
use CommerceMigration\RewardPoints\Service\RateService;
use CommerceMigration\RewardPoints\Service\SubscriptionService;
use Magento\Customer\Model\Session;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 * Points and history of the signed in customer only.
 */
class Balance extends Template
{
    /** @var \Magento\Customer\Model\Session */
    private Session $customerSession;

    /** @var \CommerceMigration\RewardPoints\Model\ResourceModel\Points */
    private Points $resource;

    /** @var \CommerceMigration\RewardPoints\Service\RateService */
    private RateService $rates;

    /** @var \CommerceMigration\RewardPoints\Model\Config */
    private Config $config;

    /** @var \Magento\Framework\Pricing\PriceCurrencyInterface */
    private PriceCurrencyInterface $priceCurrency;

    /** @var \CommerceMigration\RewardPoints\Mapper\HistoryMessageMapper */
    private HistoryMessageMapper $messages;

    /** @var \CommerceMigration\RewardPoints\Service\SubscriptionService */
    private SubscriptionService $subscriptions;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param Points $resource
     * @param RateService $rates
     * @param Config $config
     * @param PriceCurrencyInterface $priceCurrency
     * @param HistoryMessageMapper $messages
     * @param SubscriptionService $subscriptions
     * @param array $data
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        Points $resource,
        RateService $rates,
        Config $config,
        PriceCurrencyInterface $priceCurrency,
        HistoryMessageMapper $messages,
        SubscriptionService $subscriptions,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->customerSession = $customerSession;
        $this->resource = $resource;
        $this->rates = $rates;
        $this->config = $config;
        $this->priceCurrency = $priceCurrency;
        $this->messages = $messages;
        $this->subscriptions = $subscriptions;
    }

    /**
     * Get the points.
     *
     * @return int
     */
    public function getPoints(): int
    {
        return (int) ($this->account()['points_balance'] ?? 0);
    }

    /**
     * What the points are worth, empty without a rate.
     *
     * @return string
     */
    public function getWorth(): string
    {
        $websiteId = (int) $this->_storeManager->getStore()->getWebsiteId();
        $groupId = (int) $this->customerSession->getCustomerGroupId();
        $rate = $this->rates->get($websiteId, $groupId, RateService::SPEND);
        if (!$rate->isUsable()) {
            return '';
        }

        return $this->priceCurrency->convertAndFormat($rate->toAmount($this->getPoints()), false);
    }

    /**
     * Get the history, empty when the store hides it.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getHistory(): array
    {
        $account = $this->account();
        if ($account === []) {
            return [];
        }

        if (!$this->config->showHistory()) {
            return [];
        }

        $history = [];
        foreach ($this->resource->history((int) $account['reward_id']) as $row) {
            $history[] = ['message' => $this->messages->message($row)] + $row;
        }

        return $history;
    }

    /**
     * The exchange rate in words, empty without one.
     *
     * @return string
     */
    public function getRateText(): string
    {
        $websiteId = (int) $this->_storeManager->getStore()->getWebsiteId();
        $rate = $this->rates->get($websiteId, (int) $this->customerSession->getCustomerGroupId(), RateService::SPEND);
        if (!$rate->isUsable()) {
            return '';
        }

        return (string) __(
            '%1 Reward points = %2',
            $rate->getPoints(),
            $this->priceCurrency->convertAndFormat($rate->getAmount(), false)
        );
    }

    /**
     * Whether the customer gets an email.
     *
     * @param string $code
     * @return bool
     */
    public function wants(string $code): bool
    {
        return $this->subscriptions->wants((int) $this->customerSession->getCustomerId(), $code);
    }

    /**
     * Account row.
     *
     * @return array<string, mixed>
     */
    private function account(): array
    {
        $websiteId = (int) $this->_storeManager->getStore()->getWebsiteId();

        return $this->resource->find((int) $this->customerSession->getCustomerId(), $websiteId);
    }

    /**
     * The page that explains reward points, empty when none is chosen.
     *
     * @return string
     */
    public function getLandingUrl(): string
    {
        $websiteId = (int) $this->_storeManager->getStore()->getWebsiteId();
        $page = $this->config->text('general/landing_page', $websiteId);

        return $page === '' ? '' : $this->getUrl('', ['_direct' => $page]);
    }
}
