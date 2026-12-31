<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * All queries on the balance tables.
 */
class Balance extends AbstractDb
{
    private const HISTORY = 'magento_customerbalance_history';

    /**
     * Construct.
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('magento_customerbalance', 'balance_id');
    }

    /**
     * The row of a customer on a website, locked until the transaction ends when asked.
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
     * Makes sure the row exists, so that it can be locked. The unique key stops a second one.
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
            ['customer_id' => $customerId, 'website_id' => $websiteId, 'base_currency_code' => $currency],
            ['customer_id']
        );
    }

    /**
     * Write the amount.
     *
     * @param int $balanceId
     * @param string $amount
     * @return void
     */
    public function writeAmount(int $balanceId, string $amount): void
    {
        $this->getConnection()->update($this->getMainTable(), ['amount' => $amount], ['balance_id = ?' => $balanceId]);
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
     * The newest entries first.
     *
     * @param int $balanceId
     * @param int $limit
     * @param int $offset
     * @return array<int, array<string, mixed>>
     */
    public function history(int $balanceId, int $limit = 100, int $offset = 0): array
    {
        $select = $this->getConnection()->select()
            ->from($this->getTable(self::HISTORY))
            ->where('balance_id = ?', $balanceId)
            ->order(['updated_at DESC', 'history_id DESC'])
            ->limit($limit, $offset);

        return $this->getConnection()->fetchAll($select);
    }

    /**
     * How many history entries there are.
     *
     * @param int $balanceId
     * @return int
     */
    public function countHistory(int $balanceId): int
    {
        $select = $this->getConnection()->select()
            ->from($this->getTable(self::HISTORY), ['COUNT(*)'])
            ->where('balance_id = ?', $balanceId);

        return (int) $this->getConnection()->fetchOne($select);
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
            ->from(['b' => $this->getMainTable()], ['amount', 'website_id', 'base_currency_code'])
            ->join(['c' => $this->getTable('customer_entity')], 'c.entity_id = b.customer_id', ['email'])
            ->order('b.amount DESC')
            ->limit($limit);

        return $this->getConnection()->fetchAll($select);
    }

    /**
     * Set currency.
     *
     * @param int $websiteId
     * @param string $currency
     * @return void
     */
    public function setCurrency(int $websiteId, string $currency): void
    {
        $this->getConnection()->update(
            $this->getMainTable(),
            ['base_currency_code' => $currency],
            ['website_id = ?' => $websiteId]
        );
    }

    /**
     * Balances whose website no longer exists.
     *
     * @param int $customerId
     * @return int
     */
    public function countOrphans(int $customerId): int
    {
        $select = $this->getConnection()->select()
            ->from($this->getMainTable(), ['COUNT(*)'])
            ->where('customer_id = ?', $customerId)
            ->where('website_id IS NULL');

        return (int) $this->getConnection()->fetchOne($select);
    }

    /**
     * Delete orphans.
     *
     * @param int $customerId
     * @return void
     */
    public function deleteOrphans(int $customerId): void
    {
        $this->getConnection()->delete(
            $this->getMainTable(),
            ['customer_id = ?' => $customerId, 'website_id IS NULL']
        );
    }

    /**
     * Mark the newest history entry of a balance as told to the customer.
     *
     * @param int $balanceId
     * @return void
     */
    public function markNotified(int $balanceId): void
    {
        $select = $this->getConnection()->select()
            ->from($this->getTable(self::HISTORY), ['history_id'])
            ->where('balance_id = ?', $balanceId)
            ->order('history_id DESC')
            ->limit(1);
        $this->getConnection()->update(
            $this->getTable(self::HISTORY),
            ['is_customer_notified' => 1],
            ['history_id = ?' => (int) $this->getConnection()->fetchOne($select)]
        );
    }
}
