<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Model\ResourceModel;

use Magento\Framework\DB\Select;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * All queries on the reward tables.
 */
class Points extends AbstractDb
{
    private const HISTORY = 'magento_reward_history';

    private const RATE = 'magento_reward_rate';

    /**
     * Construct.
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('magento_reward', 'reward_id');
    }

    /**
     * The account of a customer on a website, locked until the transaction ends when asked.
     *
     * @param int $customerId
     * @param int $websiteId
     * @param bool $lock
     * @return array<string, mixed>
     */
    public function find(int $customerId, int $websiteId, bool $lock = false): array
    {
        $select = $this->getConnection()->select()
            ->from($this->getMainTable())
            ->where('customer_id = ?', $customerId)
            ->where('website_id = ?', $websiteId);
        if ($lock) {
            $select->forUpdate(true);
        }

        return $this->getConnection()->fetchRow($select) ?: [];
    }

    /**
     * Makes sure the account exists, so that it can be locked.
     *
     * @param int $customerId
     * @param int $websiteId
     * @param string $currency
     * @return void
     */
    public function ensure(int $customerId, int $websiteId, string $currency): void
    {
        $this->getConnection()->insertOnDuplicate(
            $this->getMainTable(),
            ['customer_id' => $customerId, 'website_id' => $websiteId, 'website_currency_code' => $currency],
            ['customer_id']
        );
    }

    /**
     * Write the balance.
     *
     * @param int $rewardId
     * @param int $points
     * @return void
     */
    public function writeBalance(int $rewardId, int $points): void
    {
        $where = ['reward_id = ?' => $rewardId];
        $this->getConnection()->update($this->getMainTable(), ['points_balance' => $points], $where);
    }

    /**
     * Add a history entry.
     *
     * @param array<string,mixed> $row
     * @return void
     */
    public function addHistory(array $row): void
    {
        $this->getConnection()->insert($this->getTable(self::HISTORY), $row);
    }

    /**
     * Marks points as spent, oldest first, so that only unspent points expire later.
     *
     * @param int $rewardId
     * @param int $points
     * @return void
     */
    public function consume(int $rewardId, int $points): void
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getTable(self::HISTORY), ['history_id', 'points_delta', 'points_used'])
            ->where('reward_id = ?', $rewardId)
            ->where('is_expired = 0')
            ->where('points_delta > points_used')
            ->order('history_id ASC');
        foreach ($connection->fetchAll($select) as $row) {
            if ($points <= 0) {
                return;
            }

            $take = min($points, (int) $row['points_delta'] - (int) $row['points_used']);
            $connection->update(
                $this->getTable(self::HISTORY),
                ['points_used' => (int) $row['points_used'] + $take],
                ['history_id = ?' => (int) $row['history_id']]
            );
            $points -= $take;
        }
    }

    /**
     * How many history entries of one kind a customer has, for one thing when it is given.
     *
     * @param int $customerId
     * @param int $websiteId
     * @param int $action
     * @param int|null $entity
     * @return int
     */
    public function countEntries(int $customerId, int $websiteId, int $action, ?int $entity = null): int
    {
        $select = $this->historyOf($customerId, $websiteId, $action)
            ->reset('columns')
            ->columns(['COUNT(*)']);
        if ($entity !== null) {
            $select->where('h.entity = ?', $entity);
        }

        return (int) $this->getConnection()->fetchOne($select);
    }

    /**
     * The entry of one kind made for one thing that has not expired, or an empty array.
     *
     * @param int $customerId
     * @param int $websiteId
     * @param int $action
     * @param int $entity
     * @return array<string, mixed>
     */
    public function entryFor(int $customerId, int $websiteId, int $action, int $entity): array
    {
        $select = $this->historyOf($customerId, $websiteId, $action)
            ->where('h.entity = ?', $entity)
            ->where('h.is_expired = 0')
            ->limit(1);

        return $this->getConnection()->fetchRow($select) ?: [];
    }

    /**
     * Write voided.
     *
     * @param int $historyId
     * @param int $points
     * @return void
     */
    public function writeVoided(int $historyId, int $points): void
    {
        $where = ['history_id = ?' => $historyId];
        $this->getConnection()->update($this->getTable(self::HISTORY), ['points_voided' => $points], $where);
    }

    /**
     * The invitation a customer registered with, or an empty array.
     *
     * @param int $customerId
     * @return array<string, mixed>
     */
    public function invitationOf(int $customerId): array
    {
        $table = $this->getTable('magento_invitation');
        if (!$this->getConnection()->isTableExists($table)) {
            return [];
        }

        $select = $this->getConnection()->select()
            ->from($table)
            ->where('referral_id = ?', $customerId)
            ->limit(1);

        return $this->getConnection()->fetchRow($select) ?: [];
    }

    /**
     * Rule points.
     *
     * @param int $ruleId
     * @return int Points the cart price rule gives.
     */
    public function rulePoints(int $ruleId): int
    {
        $select = $this->getConnection()->select()
            ->from($this->getTable('magento_reward_salesrule'), ['points_delta'])
            ->where('rule_id = ?', $ruleId);

        return (int) $this->getConnection()->fetchOne($select);
    }

    /**
     * Save rule points.
     *
     * @param int $ruleId
     * @param int $points
     * @return void
     */
    public function saveRulePoints(int $ruleId, int $points): void
    {
        $table = $this->getTable('magento_reward_salesrule');
        if ($points <= 0) {
            $this->getConnection()->delete($table, ['rule_id = ?' => $ruleId]);

            return;
        }

        $this->getConnection()->insertOnDuplicate(
            $table,
            ['rule_id' => $ruleId, 'points_delta' => $points],
            ['points_delta']
        );
    }

    /**
     * Balances of a website that is deleted stay, and keep saying which currency they are in.
     *
     * @param int $websiteId
     * @param string $currency
     * @return void
     */
    public function setCurrency(int $websiteId, string $currency): void
    {
        $where = ['website_id = ?' => $websiteId];
        $this->getConnection()->update($this->getMainTable(), ['website_currency_code' => $currency], $where);
    }

    /**
     * Delete rate.
     *
     * @param int $websiteId
     * @param int $groupId
     * @param int $direction
     * @return void
     */
    public function deleteRate(int $websiteId, int $groupId, int $direction): void
    {
        $this->getConnection()->delete($this->getTable(self::RATE), [
            'website_id = ?' => $websiteId,
            'customer_group_id = ?' => $groupId,
            'direction = ?' => $direction,
        ]);
    }

    /**
     * The dynamic expiry date follows the number of days set now.
     *
     * @param int $websiteId
     * @param int $days
     * @return void
     */
    public function writeDynamicExpiry(int $websiteId, int $days): void
    {
        $date = $days > 0 ? new \Zend_Db_Expr('DATE_ADD(created_at, INTERVAL ' . $days . ' DAY)') : null;
        $this->getConnection()->update(
            $this->getTable(self::HISTORY),
            ['expired_at_dynamic' => $date],
            ['website_id = ?' => $websiteId, 'points_delta > 0', 'is_expired = 0']
        );
    }

    /**
     * Record that the points left of an entry ran out, and take them from the balance.
     *
     * @param array<string,mixed> $entry
     * @param string $now
     * @return void
     */
    public function expire(array $entry, string $now): void
    {
        $connection = $this->getConnection();
        $left = (int) $entry['points_delta'] - (int) $entry['points_used'];
        $connection->beginTransaction();
        try {
            $balance = (int) $connection->fetchOne($connection->select()
                ->from($this->getMainTable(), ['points_balance'])
                ->where('reward_id = ?', (int) $entry['reward_id'])
                ->forUpdate(true));
            $this->writeBalance((int) $entry['reward_id'], max(0, $balance - $left));
            // The copy keeps the entry's balance figure, as Commerce.
            $copy = [
                'points_delta' => -$left,
                'points_used' => 0,
                'created_at' => $now,
                'expired_at_static' => null,
                'expired_at_dynamic' => null,
                'is_expired' => 1,
                'is_duplicate_of' => $entry['history_id'],
            ] + $entry;
            unset($copy['history_id']);
            $this->addHistory($copy);
            $where = ['history_id = ?' => (int) $entry['history_id']];
            $connection->update($this->getTable(self::HISTORY), ['is_expired' => 1], $where);
            $connection->commit();
        } catch (\Exception $exception) {
            $connection->rollBack();
            throw $exception;
        }
    }

    /**
     * History of.
     *
     * @param int $customerId
     * @param int $websiteId
     * @param int $action
     * @return Select
     */
    private function historyOf(int $customerId, int $websiteId, int $action): Select
    {
        return $this->getConnection()->select()
            ->from(['h' => $this->getTable(self::HISTORY)])
            ->join(['r' => $this->getMainTable()], 'r.reward_id = h.reward_id', [])
            ->where('r.customer_id = ?', $customerId)
            ->where('h.website_id = ?', $websiteId)
            ->where('h.action = ?', $action);
    }

    /**
     * Entries of a website whose points ran out.
     *
     * @param int $websiteId
     * @param string $field The expiry column that counts.
     * @param string $now
     * @param int $limit
     * @return array<int, array<string, mixed>>
     */
    public function expired(int $websiteId, string $field, string $now, int $limit = 500): array
    {
        $select = $this->getConnection()->select()
            ->from($this->getTable(self::HISTORY))
            ->where('website_id = ?', $websiteId)
            ->where('is_expired = 0')
            ->where('points_delta > points_used')
            ->where($field . ' IS NOT NULL')
            ->where($field . ' < ?', $now)
            ->order('history_id ASC')
            ->limit($limit);

        return $this->getConnection()->fetchAll($select);
    }

    /**
     * The newest entries first.
     *
     * @param int $rewardId
     * @param int $limit
     * @return array<int, array<string, mixed>>
     */
    public function history(int $rewardId, int $limit = 100): array
    {
        $select = $this->getConnection()->select()
            ->from($this->getTable(self::HISTORY))
            ->where('reward_id = ?', $rewardId)
            ->where('is_duplicate_of IS NULL')
            ->order('history_id DESC')
            ->limit($limit);

        return $this->getConnection()->fetchAll($select);
    }

    /**
     * Unused points of a website that expire in a period and have not been warned about.
     *
     * @param int $websiteId
     * @param string $from
     * @param string $until
     * @param string $field
     * @param int $limit
     * @return array<int, array<string, mixed>>
     */
    public function expiring(
        int $websiteId,
        string $from,
        string $until,
        string $field = 'expired_at_static',
        int $limit = 1000
    ): array {
        $select = $this->getConnection()->select()
            ->from(['h' => $this->getTable(self::HISTORY)], ['history_id', 'points_delta', 'points_used'])
            ->join(['r' => $this->getMainTable()], 'r.reward_id = h.reward_id', ['customer_id'])
            ->where('r.website_id = ?', $websiteId)
            ->where('h.is_expired = 0')
            ->where('h.notification_sent = 0')
            ->where('h.points_delta > h.points_used')
            ->where('h.' . $field . ' > ?', $from)
            ->where('h.' . $field . ' <= ?', $until)
            ->order('h.history_id ASC')
            ->limit($limit);

        return $this->getConnection()->fetchAll($select);
    }

    /**
     * Remember that a warning was sent.
     *
     * @param int[] $historyIds
     * @return void
     */
    public function markNotified(array $historyIds): void
    {
        $this->getConnection()->update(
            $this->getTable(self::HISTORY),
            ['notification_sent' => 1],
            ['history_id IN (?)' => $historyIds]
        );
    }

    /**
     * Balances with the customer's email, largest first.
     *
     * @param int $limit
     * @return array<int, array<string, mixed>>
     */
    public function overview(int $limit = 200): array
    {
        $select = $this->getConnection()->select()
            ->from(['r' => $this->getMainTable()], ['points_balance', 'website_id'])
            ->join(['c' => $this->getTable('customer_entity')], 'c.entity_id = r.customer_id', ['email'])
            ->order('r.points_balance DESC')
            ->limit($limit);

        return $this->getConnection()->fetchAll($select);
    }

    /**
     * The most specific rate: website and group first, then those that apply to all (0).
     *
     * @param int $websiteId
     * @param int $groupId
     * @param int $direction
     * @return array<string, mixed>
     */
    public function rate(int $websiteId, int $groupId, int $direction): array
    {
        $select = $this->getConnection()->select()
            ->from($this->getTable(self::RATE))
            ->where('direction = ?', $direction)
            ->where('website_id IN (?)', [$websiteId, 0])
            ->where('customer_group_id IN (?) OR customer_group_id IS NULL', [$groupId, 0])
            ->order(['website_id DESC', 'customer_group_id DESC'])
            ->limit(1);

        return $this->getConnection()->fetchRow($select) ?: [];
    }

    /**
     * All rates.
     *
     * @return array<int, array<string, mixed>>
     */
    public function rates(): array
    {
        $select = $this->getConnection()->select()
            ->from($this->getTable(self::RATE))
            ->order(['direction', 'website_id', 'customer_group_id']);

        return $this->getConnection()->fetchAll($select);
    }

    /**
     * Add or replace a rate.
     *
     * @param array<string,mixed> $row
     * @return void
     */
    public function saveRate(array $row): void
    {
        $this->getConnection()->insertOnDuplicate($this->getTable(self::RATE), $row, ['points', 'currency_amount']);
    }
}
