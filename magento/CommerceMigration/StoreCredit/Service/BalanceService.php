<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Service;

use CommerceMigration\StoreCredit\Data\Balance;
use CommerceMigration\StoreCredit\Exception\BalanceException;
use CommerceMigration\StoreCredit\Mapper\BalanceMapper;
use CommerceMigration\StoreCredit\Model\ResourceModel\Balance as BalanceResource;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The only place a balance changes: inside a transaction, with the row locked, and always recorded.
 */
class BalanceService
{
    // The values Commerce stores in the action column. Confirm against a store that has history rows.
    public const UPDATED = 1;

    public const CREATED = 2;

    public const USED = 3;

    public const REFUNDED = 4;

    public const REVERTED = 5;

    /** @var \CommerceMigration\StoreCredit\Model\ResourceModel\Balance */
    private BalanceResource $resource;

    /** @var \CommerceMigration\StoreCredit\Mapper\BalanceMapper */
    private BalanceMapper $mapper;

    /** @var \Magento\Framework\App\ResourceConnection */
    private ResourceConnection $resourceConnection;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var \Magento\Framework\Stdlib\DateTime\DateTime */
    private DateTime $dateTime;

    /**
     * Constructor.
     *
     * @param BalanceResource $resource
     * @param BalanceMapper $mapper
     * @param ResourceConnection $resourceConnection
     * @param StoreManagerInterface $storeManager
     * @param DateTime $dateTime
     */
    public function __construct(
        BalanceResource $resource,
        BalanceMapper $mapper,
        ResourceConnection $resourceConnection,
        StoreManagerInterface $storeManager,
        DateTime $dateTime
    ) {
        $this->resource = $resource;
        $this->mapper = $mapper;
        $this->resourceConnection = $resourceConnection;
        $this->storeManager = $storeManager;
        $this->dateTime = $dateTime;
    }

    /**
     * Get the balance.
     *
     * @param int $customerId
     * @param int $websiteId
     * @return Balance
     */
    public function get(int $customerId, int $websiteId): Balance
    {
        return $this->mapper->map($this->resource->find($customerId, $websiteId));
    }

    /**
     * Record that the customer was emailed about the latest change.
     *
     * @param int $customerId
     * @param int $websiteId
     * @return void
     */
    public function markNotified(int $customerId, int $websiteId): void
    {
        $this->resource->markNotified($this->get($customerId, $websiteId)->getBalanceId());
    }

    /**
     * Adds to the balance, or takes from it when the amount is negative.
     *
     * @param int $customerId
     * @param int $websiteId
     * @param float $delta
     * @param int $action
     * @param string $info
     * @return void
     * @throws BalanceException
     */
    public function change(int $customerId, int $websiteId, float $delta, int $action, string $info): void
    {
        $delta = round($delta, 4);
        if ($delta === 0.0) {
            return;
        }

        $connection = $this->resourceConnection->getConnection();
        $connection->beginTransaction();
        try {
            $currency = (string) $this->storeManager->getWebsite($websiteId)->getBaseCurrencyCode();
            $this->resource->ensure($customerId, $websiteId, $currency);
            $balance = $this->mapper->map($this->resource->find($customerId, $websiteId, true));
            if ($action === self::UPDATED) {
                if ($this->resource->countHistory($balance->getBalanceId()) === 0) {
                    $action = self::CREATED;
                }
            }

            $this->write($balance, $delta, $action, $info);
            $connection->commit();
        } catch (\Exception $exception) {
            $connection->rollBack();
            throw $exception;
        }
    }

    /**
     * Write.
     *
     * @param Balance $balance The locked row.
     * @param float $delta
     * @param int $action
     * @param string $info
     * @return void
     * @throws BalanceException
     */
    private function write(Balance $balance, float $delta, int $action, string $info): void
    {
        $amount = round($balance->getAmount() + $delta, 4);
        if ($amount < 0) {
            throw new BalanceException(__('There is not enough store credit.'));
        }

        $this->resource->writeAmount($balance->getBalanceId(), number_format($amount, 4, '.', ''));
        $this->resource->addHistory([
            'balance_id' => $balance->getBalanceId(),
            'updated_at' => $this->dateTime->gmtDate(),
            'action' => $action,
            'balance_amount' => number_format($amount, 4, '.', ''),
            'balance_delta' => number_format($delta, 4, '.', ''),
            'additional_info' => mb_substr($info, 0, 255),
        ]);
    }
}
