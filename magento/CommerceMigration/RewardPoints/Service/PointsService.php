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
use CommerceMigration\RewardPoints\Model\ResourceModel\Points;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The only place a balance changes: inside a transaction, with the row locked, and always recorded.
 */
class PointsService
{
    // The values Commerce stores in the action column.
    public const ADMIN = 0;
    public const SPENT = 1;
    public const REGISTER = 2;
    public const NEWSLETTER = 3;
    public const INVITATION_CUSTOMER = 4;
    public const INVITATION_ORDER = 5;
    public const REVIEW = 6;
    public const ORDER = 8;
    public const RETURNED = 9;
    public const PROMOTION = 10;
    public const REVERTED = 11;
    public const VOIDED = 12;

    /** @var \CommerceMigration\RewardPoints\Model\ResourceModel\Points */
    private Points $resource;

    /** @var \CommerceMigration\RewardPoints\Model\Config */
    private Config $config;

    /** @var \Magento\Framework\App\ResourceConnection */
    private ResourceConnection $resourceConnection;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var \Magento\Framework\Stdlib\DateTime\DateTime */
    private DateTime $dateTime;

    /**
     * Constructor.
     *
     * @param Points $resource
     * @param Config $config
     * @param ResourceConnection $resourceConnection
     * @param StoreManagerInterface $storeManager
     * @param DateTime $dateTime
     */
    public function __construct(
        Points $resource,
        Config $config,
        ResourceConnection $resourceConnection,
        StoreManagerInterface $storeManager,
        DateTime $dateTime
    ) {
        $this->resource = $resource;
        $this->config = $config;
        $this->resourceConnection = $resourceConnection;
        $this->storeManager = $storeManager;
        $this->dateTime = $dateTime;
    }

    /**
     * Get the balance.
     *
     * @param int $customerId
     * @param int $websiteId
     * @return int
     */
    public function balance(int $customerId, int $websiteId): int
    {
        return (int) ($this->resource->find($customerId, $websiteId)['points_balance'] ?? 0);
    }

    /**
     * Change the balance. Earning stops at the maximum balance; spending more than there is fails.
     *
     * @param int $customerId
     * @param int $websiteId
     * @param Change $change
     * @return int The points really added or taken.
     * @throws BalanceException
     */
    public function change(int $customerId, int $websiteId, Change $change): int
    {
        if ($change->getDelta() === 0) {
            return 0;
        }

        $connection = $this->resourceConnection->getConnection();
        $connection->beginTransaction();
        try {
            $currency = (string) $this->storeManager->getWebsite($websiteId)->getBaseCurrencyCode();
            $this->resource->ensure($customerId, $websiteId, $currency);
            $account = $this->resource->find($customerId, $websiteId, true);
            $delta = $this->write($account, $websiteId, $change);
            $connection->commit();
        } catch (\Exception $exception) {
            $connection->rollBack();
            throw $exception;
        }

        return $delta;
    }

    /**
     * Write.
     *
     * @param array $account The locked row.
     * @param int $websiteId
     * @param Change $change
     * @return int
     * @throws BalanceException
     */
    private function write(array $account, int $websiteId, Change $change): int
    {
        $balance = (int) $account['points_balance'];
        $delta = $change->getDelta();
        $maximum = $this->config->number('general/max_points_balance', $websiteId);
        if ($delta > 0) {
            if ($maximum > 0) {
                $delta = max(0, min($delta, $maximum - $balance));
            }
        }

        if ($delta === 0) {
            return 0;
        }

        if ($balance + $delta < 0) {
            throw new BalanceException(__('There are not enough reward points.'));
        }

        $rewardId = (int) $account['reward_id'];
        if ($delta < 0) {
            $this->resource->consume($rewardId, -$delta);
        }

        $this->resource->writeBalance($rewardId, $balance + $delta);
        $expires = $this->expiry($websiteId, $delta);
        $this->resource->addHistory([
            'reward_id' => $rewardId,
            'website_id' => $websiteId,
            'action' => $change->getAction(),
            'entity' => $change->getEntity(),
            'points_balance' => $balance + $delta,
            'points_delta' => $delta,
            'currency_delta' => number_format($change->getCurrencyDelta(), 4, '.', ''),
            'base_currency_code' => (string) $account['website_currency_code'],
            'additional_data' => $change->getDetails() === [] ? '{}' : (string) json_encode($change->getDetails()),
            'comment' => $change->getComment(),
            'created_at' => $this->dateTime->gmtDate(),
            'expired_at_static' => $expires,
            'expired_at_dynamic' => $expires,
        ]);

        return $delta;
    }

    /**
     * When added points expire, null for never.
     *
     * @param int $websiteId
     * @param int $delta
     * @return string|null
     */
    private function expiry(int $websiteId, int $delta): ?string
    {
        $days = $this->config->number('general/expiration_days', $websiteId);
        if ($delta <= 0) {
            return null;
        }

        if ($days === 0) {
            return null;
        }

        return $this->dateTime->gmtDate(null, $this->dateTime->gmtTimestamp() + $days * 86400);
    }
}
