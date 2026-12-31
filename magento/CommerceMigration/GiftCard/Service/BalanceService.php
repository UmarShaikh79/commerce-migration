<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use CommerceMigration\GiftCard\Api\Data\AccountInterface;
use CommerceMigration\GiftCard\Exception\BalanceException;
use CommerceMigration\GiftCard\Model\ResourceModel\Account as AccountResource;
use CommerceMigration\GiftCard\Model\ResourceModel\History;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Stdlib\DateTime\DateTime;

/**
 * The only place a balance changes: inside a transaction, with the row locked, and always recorded.
 */
class BalanceService
{
    public const CREATED = 0;

    public const USED = 1;

    public const SENT = 2;
    public const REDEEMED = 3;

    public const UPDATED = 5;

    /** @var \CommerceMigration\GiftCard\Model\ResourceModel\Account */
    private AccountResource $accountResource;

    /** @var \CommerceMigration\GiftCard\Model\ResourceModel\History */
    private History $history;

    /** @var \Magento\Framework\App\ResourceConnection */
    private ResourceConnection $resourceConnection;

    /** @var \Magento\Framework\Stdlib\DateTime\DateTime */
    private DateTime $dateTime;

    /**
     * Constructor.
     *
     * @param AccountResource $accountResource
     * @param History $history
     * @param ResourceConnection $resourceConnection
     * @param DateTime $dateTime
     */
    public function __construct(
        AccountResource $accountResource,
        History $history,
        ResourceConnection $resourceConnection,
        DateTime $dateTime
    ) {
        $this->accountResource = $accountResource;
        $this->history = $history;
        $this->resourceConnection = $resourceConnection;
        $this->dateTime = $dateTime;
    }

    /**
     * Adds to the balance, or takes from it when the amount is negative.
     *
     * @param int $accountId
     * @param float $amount
     * @param int $action
     * @param string $info
     * @return void
     * @throws BalanceException
     */
    public function change(int $accountId, float $amount, int $action, string $info): void
    {
        $connection = $this->resourceConnection->getConnection();
        $connection->beginTransaction();
        try {
            $row = $this->row($accountId);
            $this->write($row, (float) $row['balance'] + $amount, $action, $info);
            $connection->commit();
        } catch (\Exception $exception) {
            $connection->rollBack();
            throw $exception;
        }
    }

    /**
     * Makes the balance a given amount. Nothing is recorded when it already is.
     *
     * @param int $accountId
     * @param float $balance
     * @param string $info
     * @return void
     * @throws BalanceException
     */
    public function set(int $accountId, float $balance, string $info): void
    {
        $connection = $this->resourceConnection->getConnection();
        $connection->beginTransaction();
        try {
            $row = $this->row($accountId);
            if (round($balance - (float) $row['balance'], 4) !== 0.0) {
                $this->write($row, $balance, self::UPDATED, $info);
            }

            $connection->commit();
        } catch (\Exception $exception) {
            $connection->rollBack();
            throw $exception;
        }
    }

    /**
     * Empties a card that its owner turns into store credit.
     *
     * @param int $accountId
     * @param string $info
     * @return float What was on the card.
     * @throws BalanceException
     */
    public function redeem(int $accountId, string $info): float
    {
        $connection = $this->resourceConnection->getConnection();
        $connection->beginTransaction();
        try {
            $row = $this->row($accountId);
            $amount = round((float) $row['balance'], 4);
            if ($amount <= 0) {
                throw new BalanceException(__('This gift card has no balance left.'));
            }

            $this->accountResource->writeBalance($accountId, '0.0000', AccountInterface::STATE_REDEEMED);
            $this->record($accountId, self::REDEEMED, 0.0, -$amount, $info);
            $connection->commit();
        } catch (\Exception $exception) {
            $connection->rollBack();
            throw $exception;
        }

        return $amount;
    }

    /**
     * The first history entry of a new card.
     *
     * @param int $accountId
     * @param float $balance
     * @param string $info
     * @return void
     */
    public function recordCreated(int $accountId, float $balance, string $info): void
    {
        $this->record($accountId, self::CREATED, $balance, $balance, $info);
    }

    /**
     * Record sent.
     *
     * @param int $accountId
     * @param float $balance
     * @param string $info
     * @return void
     */
    public function recordSent(int $accountId, float $balance, string $info): void
    {
        $this->record($accountId, self::SENT, $balance, 0.0, $info);
    }

    /**
     * Row.
     *
     * @param int $accountId
     * @return array<string, mixed>
     * @throws BalanceException
     */
    private function row(int $accountId): array
    {
        $row = $this->accountResource->lock($accountId);
        if ($row === []) {
            throw new BalanceException(__('The gift card does not exist.'));
        }

        return $row;
    }

    /**
     * Write.
     *
     * @param array $row The locked account.
     * @param float $balance
     * @param int $action
     * @param string $info
     * @return void
     * @throws BalanceException
     */
    private function write(array $row, float $balance, int $action, string $info): void
    {
        $balance = round($balance, 4);
        if ($balance < 0) {
            throw new BalanceException(__('The gift card does not have enough balance.'));
        }

        $accountId = (int) $row['giftcardaccount_id'];
        $delta = round($balance - (float) $row['balance'], 4);
        $this->accountResource->writeBalance(
            $accountId,
            number_format($balance, 4, '.', ''),
            $this->state((int) $row['state'], $balance)
        );
        $this->record($accountId, $action, $balance, $delta, $info);
    }

    /**
     * An empty card is used up; a card that gets money back is available again.
     *
     * @param int $state
     * @param float $balance
     * @return int
     */
    private function state(int $state, float $balance): int
    {
        if ($balance === 0.0) {
            if ($state === AccountInterface::STATE_AVAILABLE) {
                return AccountInterface::STATE_USED;
            }
        }

        if ($balance <= 0) {
            return $state;
        }

        if ($state === AccountInterface::STATE_AVAILABLE) {
            return $state;
        }

        return AccountInterface::STATE_AVAILABLE;
    }

    /**
     * Record.
     *
     * @param int $accountId
     * @param int $action
     * @param float $balance
     * @param float $delta
     * @param string $info
     * @return void
     */
    private function record(int $accountId, int $action, float $balance, float $delta, string $info): void
    {
        $this->history->add([
            'giftcardaccount_id' => $accountId,
            'updated_at' => $this->dateTime->gmtDate(),
            'action' => $action,
            'balance_amount' => number_format($balance, 4, '.', ''),
            'balance_delta' => number_format($delta, 4, '.', ''),
            'additional_info' => mb_substr($info, 0, 255),
        ]);
    }
}
