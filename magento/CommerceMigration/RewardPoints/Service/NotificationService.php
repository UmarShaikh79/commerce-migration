<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Service;

use CommerceMigration\RewardPoints\Mapper\HistoryMessageMapper;
use CommerceMigration\RewardPoints\Model\ResourceModel\Points;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\App\Area;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Url;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * The points emails. Template ids, settings and variables are those of the original store,
 * so that templates a store has customised keep working.
 */
class NotificationService
{
    public const UPDATE_ATTRIBUTE = 'reward_update_notification';

    public const WARNING_ATTRIBUTE = 'reward_warning_notification';

    /** @var \Magento\Customer\Api\CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var \Magento\Framework\Mail\Template\TransportBuilder */
    private TransportBuilder $transports;

    /** @var \Magento\Framework\App\Config\ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /** @var \CommerceMigration\RewardPoints\Model\ResourceModel\Points */
    private Points $resource;

    /** @var \CommerceMigration\RewardPoints\Service\RateService */
    private RateService $rates;

    /** @var \Magento\Framework\Pricing\PriceCurrencyInterface */
    private PriceCurrencyInterface $priceCurrency;

    /** @var \CommerceMigration\RewardPoints\Mapper\HistoryMessageMapper */
    private HistoryMessageMapper $messages;

    /** @var \Magento\Framework\Url */
    private Url $storefrontUrl;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /** @var \CommerceMigration\RewardPoints\Service\SubscriptionService */
    private SubscriptionService $subscriptions;

    /**
     * Constructor.
     *
     * @param CustomerRepositoryInterface $customers
     * @param StoreManagerInterface $storeManager
     * @param TransportBuilder $transports
     * @param ScopeConfigInterface $scopeConfig
     * @param Points $resource
     * @param RateService $rates
     * @param PriceCurrencyInterface $priceCurrency
     * @param HistoryMessageMapper $messages
     * @param Url $storefrontUrl
     * @param LoggerInterface $logger
     * @param SubscriptionService $subscriptions
     */
    public function __construct(
        CustomerRepositoryInterface $customers,
        StoreManagerInterface $storeManager,
        TransportBuilder $transports,
        ScopeConfigInterface $scopeConfig,
        Points $resource,
        RateService $rates,
        PriceCurrencyInterface $priceCurrency,
        HistoryMessageMapper $messages,
        Url $storefrontUrl,
        LoggerInterface $logger,
        SubscriptionService $subscriptions
    ) {
        $this->customers = $customers;
        $this->storeManager = $storeManager;
        $this->transports = $transports;
        $this->scopeConfig = $scopeConfig;
        $this->resource = $resource;
        $this->rates = $rates;
        $this->priceCurrency = $priceCurrency;
        $this->messages = $messages;
        $this->storefrontUrl = $storefrontUrl;
        $this->logger = $logger;
        $this->subscriptions = $subscriptions;
    }

    /**
     * Tell a subscribed customer that their points changed.
     *
     * @param int $customerId
     * @param int $websiteId
     * @return bool Whether it was sent.
     */
    public function sendBalanceUpdate(int $customerId, int $websiteId): bool
    {
        try {
            $customer = $this->customers->getById($customerId);
            if (!$this->subscriptions->wants($customerId, self::UPDATE_ATTRIBUTE)) {
                return false;
            }

            $account = $this->resource->find($customerId, $websiteId);
            $entry = $this->resource->history((int) ($account['reward_id'] ?? 0), 1)[0] ?? null;
            if ($entry === null) {
                return false;
            }

            $storeId = $this->storeId($customer, $websiteId);
            $points = (int) $account['points_balance'];
            $before = $points - (int) $entry['points_delta'];
            $this->send($customer, $storeId, 'balance_update_template', [
                'store' => $this->storeManager->getStore($storeId),
                'customer_name' => $this->name($customer),
                'unsubscription_url' => $this->unsubscribeUrl('update', $storeId),
                'points_balance' => $points,
                'reward_amount_was' => $this->worth($customer, $websiteId, $before, $storeId),
                'reward_amount_now' => $this->worth($customer, $websiteId, $points, $storeId),
                'reward_pts_was' => $before,
                'reward_pts_change' => (int) $entry['points_delta'],
                'update_message' => $this->messages->message($entry),
                'update_comment' => (string) $entry['comment'],
            ]);
        } catch (\Exception $exception) {
            $this->logger->error('Reward points mail not sent.', ['exception' => $exception]);

            return false;
        }

        return true;
    }

    /**
     * Warn a subscribed customer that points are about to expire.
     *
     * @param int $customerId
     * @param int $websiteId
     * @param int $expiring Points that will be lost.
     * @param int $daysLeft
     * @return bool Whether it was sent.
     */
    public function sendExpiryWarning(int $customerId, int $websiteId, int $expiring, int $daysLeft): bool
    {
        try {
            $customer = $this->customers->getById($customerId);
            if (!$this->subscriptions->wants($customerId, self::WARNING_ATTRIBUTE)) {
                return false;
            }

            $storeId = $this->storeId($customer, $websiteId);
            $points = (int) ($this->resource->find($customerId, $websiteId)['points_balance'] ?? 0);
            $this->send($customer, $storeId, 'expiry_warning_template', [
                'store' => $this->storeManager->getStore($storeId),
                'customer_name' => $this->name($customer),
                'unsubscription_url' => $this->unsubscribeUrl('warning', $storeId),
                'remaining_days' => $daysLeft,
                'points_balance' => $points,
                'points_expiring' => $expiring,
                'reward_amount_now' => $this->worth($customer, $websiteId, $points, $storeId),
                'update_message' => '',
            ]);
        } catch (\Exception $exception) {
            $this->logger->error('Reward expiry mail not sent.', ['exception' => $exception]);

            return false;
        }

        return true;
    }

    /**
     * Send one of the two templates.
     *
     * @param CustomerInterface $customer
     * @param int $storeId
     * @param string $templateSetting
     * @param array<string,mixed> $variables
     * @return void
     */
    private function send(CustomerInterface $customer, int $storeId, string $templateSetting, array $variables): void
    {
        $this->transports->setTemplateIdentifier($this->setting($templateSetting, $storeId))
            ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
            ->setTemplateVars($variables)
            ->setFromByScope($this->setting('email_sender', $storeId), $storeId)
            ->addTo($customer->getEmail())
            ->getTransport()
            ->sendMessage();
    }

    /**
     * A notification setting of a store.
     *
     * @param string $field
     * @param int $storeId
     * @return string
     */
    private function setting(string $field, int $storeId): string
    {
        return (string) $this->scopeConfig->getValue(
            'magento_reward/notification/' . $field,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * The customer's store, or the website's default.
     *
     * @param CustomerInterface $customer
     * @param int $websiteId
     * @return int
     */
    private function storeId(CustomerInterface $customer, int $websiteId): int
    {
        return (int) $customer->getStoreId()
            ?: (int) $this->storeManager->getWebsite($websiteId)->getDefaultStore()->getId();
    }

    /**
     * Full name.
     *
     * @param CustomerInterface $customer
     * @return string
     */
    private function name(CustomerInterface $customer): string
    {
        return trim($customer->getFirstname() . ' ' . $customer->getLastname());
    }

    /**
     * What points are worth, formatted.
     *
     * @param CustomerInterface $customer
     * @param int $websiteId
     * @param int $points
     * @param int $storeId
     * @return string
     */
    private function worth(CustomerInterface $customer, int $websiteId, int $points, int $storeId): string
    {
        $rate = $this->rates->get($websiteId, (int) $customer->getGroupId(), RateService::SPEND);

        return (string) $this->priceCurrency->format($rate->toAmount($points), false, 2, $storeId);
    }

    /**
     * Link that stops one of the emails.
     *
     * @param string $notification
     * @param int $storeId
     * @return string
     */
    private function unsubscribeUrl(string $notification, int $storeId): string
    {
        return $this->storefrontUrl->getUrl(
            'reward/customer/unsubscribe',
            ['notification' => $notification, '_scope' => $storeId, '_nosid' => true]
        );
    }
}
