<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Model\Resolver;

use CommerceMigration\RewardPoints\Data\Rate;
use CommerceMigration\RewardPoints\Mapper\HistoryMessageMapper;
use CommerceMigration\RewardPoints\Model\Config;
use CommerceMigration\RewardPoints\Model\ResourceModel\Points;
use CommerceMigration\RewardPoints\Service\RateService;
use CommerceMigration\RewardPoints\Service\SubscriptionService;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * The customer's reward points.
 */
class Balance implements ResolverInterface
{
    /** @var \CommerceMigration\RewardPoints\Model\Config */
    private Config $config;

    /** @var \CommerceMigration\RewardPoints\Model\ResourceModel\Points */
    private Points $resource;

    /** @var \CommerceMigration\RewardPoints\Service\RateService */
    private RateService $rates;

    /** @var \CommerceMigration\RewardPoints\Mapper\HistoryMessageMapper */
    private HistoryMessageMapper $messages;

    /** @var \CommerceMigration\RewardPoints\Service\SubscriptionService */
    private SubscriptionService $subscriptions;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param Points $resource
     * @param RateService $rates
     * @param HistoryMessageMapper $messages
     * @param SubscriptionService $subscriptions
     */
    public function __construct(
        Config $config,
        Points $resource,
        RateService $rates,
        HistoryMessageMapper $messages,
        SubscriptionService $subscriptions
    ) {
        $this->config = $config;
        $this->resource = $resource;
        $this->rates = $rates;
        $this->messages = $messages;
        $this->subscriptions = $subscriptions;
    }

    /**
     * @inheritdoc
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ) {
        if (!$context->getUserId()) {
            throw new GraphQlAuthorizationException(__('The current customer isn\'t authorized.'));
        }

        $store = $context->getExtensionAttributes()->getStore();
        $websiteId = (int) $store->getWebsiteId();
        if (!$this->config->isEnabled($websiteId)) {
            return null;
        }

        $groupId = (int) ($context->getExtensionAttributes()->getCustomerGroupId() ?? 0);
        $spend = $this->rates->get($websiteId, $groupId, RateService::SPEND);
        $earn = $this->rates->get($websiteId, $groupId, RateService::EARN);
        $account = $this->resource->find((int) $context->getUserId(), $websiteId);
        $currency = $store->getCurrentCurrency()->getCode();
        $points = (int) ($account['points_balance'] ?? 0);

        return [
            'balance' => [
                'points' => $points,
                'money' => ['value' => $spend->toAmount($points), 'currency' => $currency],
            ],
            'exchange_rates' => [
                'earning' => ['points' => $earn->getPoints(), 'currency_amount' => $earn->getAmount()],
                'redemption' => ['points' => $spend->getPoints(), 'currency_amount' => $spend->getAmount()],
            ],
            'subscription_status' => [
                'balance_updates' => $this->status((int) $context->getUserId(), 'reward_update_notification'),
                'points_expiration_notifications' => $this->status(
                    (int) $context->getUserId(),
                    'reward_warning_notification'
                ),
            ],
            'balance_history' => $this->history($account, $spend, $currency),
        ];
    }

    /**
     * Whether the customer asked for these emails.
     *
     * @param int $customerId
     * @param string $code
     * @return string
     */
    private function status(int $customerId, string $code): string
    {
        return $this->subscriptions->wants($customerId, $code) ? 'SUBSCRIBED' : 'NOT_SUBSCRIBED';
    }

    /**
     * History entries, empty when the store hides them.
     *
     * @param array<string,mixed> $account
     * @param Rate $spend
     * @param string $currency
     * @return array<int, array<string, mixed>>
     */
    private function history(array $account, Rate $spend, string $currency): array
    {
        if ($account === []) {
            return [];
        }

        if (!$this->config->showHistory()) {
            return [];
        }

        $history = [];
        foreach ($this->resource->history((int) $account['reward_id']) as $row) {
            $points = (int) $row['points_balance'];
            $money = (float) ($row['currency_amount'] ?? 0) ?: $spend->toAmount($points);
            $history[] = [
                'balance' => ['points' => $points, 'money' => ['value' => $money, 'currency' => $currency]],
                'points_change' => (int) $row['points_delta'],
                'change_reason' => $this->messages->message($row),
                'date' => $row['created_at'],
            ];
        }

        return $history;
    }
}
