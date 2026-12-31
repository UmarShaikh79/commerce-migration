<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * All queries on the company credit tables.
 */
class Credit extends AbstractDb
{
    private const HISTORY = 'company_credit_history';

    /**
     * Construct.
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('company_credit', 'entity_id');
    }

    /**
     * The credit of a company.
     *
     * @param int $companyId
     * @return array
     */
    public function find(int $companyId): array
    {
        $select = $this->getConnection()->select()
            ->from($this->getMainTable())
            ->where('company_id = ?', $companyId)
            ->order('entity_id ASC')
            ->limit(1);

        return $this->getConnection()->fetchRow($select) ?: [];
    }

    /**
     * Holds the company until the transaction ends. The credit table has no unique key to rely on.
     *
     * @param int $companyId
     * @return bool
     */
    public function lockCompany(int $companyId): bool
    {
        $select = $this->getConnection()->select()
            ->from($this->getTable('company'), ['entity_id'])
            ->where('entity_id = ?', $companyId)
            ->forUpdate(true);

        return (bool) $this->getConnection()->fetchOne($select);
    }

    /**
     * Write a credit row.
     *
     * @param int $creditId
     * @param array $row
     * @return int
     */
    public function write(int $creditId, array $row): int
    {
        if ($creditId === 0) {
            $this->getConnection()->insert($this->getMainTable(), $row);

            return (int) $this->getConnection()->lastInsertId($this->getMainTable());
        }

        $this->getConnection()->update($this->getMainTable(), $row, ['entity_id = ?' => $creditId]);

        return $creditId;
    }

    /**
     * Add a history entry.
     *
     * @param array $row
     * @return int
     */
    public function addHistory(array $row): int
    {
        $this->getConnection()->insert($this->getTable(self::HISTORY), $row);

        return (int) $this->getConnection()->lastInsertId($this->getTable(self::HISTORY));
    }

    /**
     * The company an order was charged to, read from the history. Also works for orders placed before.
     *
     * @param string $incrementId
     * @return int
     */
    public function companyOfOrder(string $incrementId): int
    {
        $note = '%"order":"' . $this->escapeLike($incrementId) . '"%';
        $select = $this->getConnection()->select()
            ->from(['h' => $this->getTable(self::HISTORY)], [])
            ->join(['c' => $this->getMainTable()], 'c.entity_id = h.company_credit_id', ['company_id'])
            ->where('h.comment LIKE ?', $note)
            ->order('h.entity_id ASC')
            ->limit(1);

        return (int) $this->getConnection()->fetchOne($select);
    }

    /**
     * History of an account, newest first.
     *
     * @param int $creditId
     * @param int $limit
     * @param int $page
     * @param array $filters Column => value.
     * @return array
     */
    public function history(int $creditId, int $limit = 100, int $page = 1, array $filters = []): array
    {
        $select = $this->historySelect($creditId, $filters)->order('entity_id DESC')->limitPage($page, $limit);

        return $this->getConnection()->fetchAll($select);
    }

    /**
     * How many history rows an account has.
     *
     * @param int $creditId
     * @param array $filters
     * @return int
     */
    public function countHistory(int $creditId, array $filters = []): int
    {
        $select = $this->historySelect($creditId, $filters)->reset('columns')->columns('COUNT(*)');

        return (int) $this->getConnection()->fetchOne($select);
    }

    /**
     * One history row.
     *
     * @param int $historyId
     * @return array
     */
    public function entry(int $historyId): array
    {
        $select = $this->getConnection()->select()
            ->from($this->getTable(self::HISTORY))
            ->where('entity_id = ?', $historyId);

        return $this->getConnection()->fetchRow($select) ?: [];
    }

    /**
     * Change a history row.
     *
     * @param int $historyId
     * @param array $row
     * @return void
     */
    public function updateEntry(int $historyId, array $row): void
    {
        $this->getConnection()->update($this->getTable(self::HISTORY), $row, ['entity_id = ?' => $historyId]);
    }

    /**
     * Remove a deleted customer from the history.
     *
     * @param int $customerId
     * @return void
     */
    public function forgetCustomer(int $customerId): void
    {
        $this->getConnection()->update(
            $this->getTable(self::HISTORY),
            ['user_id' => null],
            ['user_id = ?' => $customerId, 'user_type = ?' => 3]
        );
    }

    /**
     * An account by its own id.
     *
     * @param int $creditId
     * @return array
     */
    public function account(int $creditId): array
    {
        $select = $this->getConnection()->select()->from($this->getMainTable())->where('entity_id = ?', $creditId);

        return $this->getConnection()->fetchRow($select) ?: [];
    }

    /**
     * Accounts of several companies.
     *
     * @param int[] $companyIds
     * @return array Company id => row.
     */
    public function accounts(array $companyIds): array
    {
        $select = $this->getConnection()->select()
            ->from($this->getMainTable(), ['company_id', 'credit_limit', 'balance', 'currency_code'])
            ->where('company_id IN (?)', $companyIds ?: [0]);

        return $this->getConnection()->fetchAssoc($select);
    }

    /**
     * Accounts or history rows matching API search criteria.
     *
     * @param bool $history
     * @param \Magento\Framework\Api\SearchCriteriaInterface $criteria
     * @return array Rows and total count.
     */
    public function search(bool $history, $criteria): array
    {
        $connection = $this->getConnection();
        $table = $history ? $this->getTable(self::HISTORY) : $this->getMainTable();
        $columns = $connection->describeTable($table);
        $select = $connection->select()->from($table);
        $column = static fn (string $field): ?string => isset($columns[$field]) ? $field
            : ($field === 'id' ? 'entity_id' : null);
        foreach ($criteria->getFilterGroups() as $group) {
            $any = [];
            foreach ($group->getFilters() as $filter) {
                $field = $column((string) $filter->getField());
                $condition = $filter->getConditionType() ?: 'eq';
                $any[] = $field === null ? '1 = 0' : $connection->prepareSqlCondition(
                    $connection->quoteIdentifier($field),
                    [$condition => $filter->getValue()]
                );
            }

            if ($any) {
                $select->where(implode(' OR ', $any));
            }
        }

        $count = (int) $connection->fetchOne((clone $select)->reset('columns')->columns('COUNT(*)'));
        foreach ($criteria->getSortOrders() ?: [] as $sort) {
            $field = $column((string) $sort->getField());
            if ($field !== null) {
                $select->order($field . ($sort->getDirection() === 'DESC' ? ' DESC' : ' ASC'));
            }
        }

        if ($criteria->getPageSize()) {
            $select->limitPage(max(1, (int) $criteria->getCurrentPage()), (int) $criteria->getPageSize());
        }

        return ['items' => $connection->fetchAll($select), 'total' => $count];
    }

    /**
     * The company a customer belongs to.
     *
     * @param int $customerId
     * @return int
     */
    public function companyOfCustomer(int $customerId): int
    {
        $select = $this->getConnection()->select()
            ->from($this->getTable('company_advanced_customer_entity'), 'company_id')
            ->where('customer_id = ?', $customerId);

        return (int) $this->getConnection()->fetchOne($select);
    }

    /**
     * Companies whose credit is in a currency.
     *
     * @param string $currency
     * @return int[]
     */
    public function companiesIn(string $currency): array
    {
        $select = $this->getConnection()->select()
            ->from($this->getMainTable(), 'company_id')
            ->where('currency_code = ?', $currency);

        return array_map('intval', $this->getConnection()->fetchCol($select));
    }

    /**
     * Companies with a limit or a balance, those that owe most first.
     *
     * @param string $search
     * @param int $limit
     * @return array
     */
    public function overview(string $search = '', int $limit = 100): array
    {
        $select = $this->getConnection()->select()
            ->from(['c' => $this->getTable('company')], ['company_id' => 'entity_id', 'company_name'])
            ->joinLeft(
                ['r' => $this->getMainTable()],
                'r.company_id = c.entity_id',
                ['credit_limit', 'balance', 'currency_code', 'exceed_limit']
            )
            ->order(['r.balance ASC', 'c.company_name ASC'])
            ->limit($limit);
        $this->narrow($select, $search);

        return $this->getConnection()->fetchAll($select);
    }

    /**
     * The customer who administers a company.
     *
     * @param int $companyId
     * @return int
     */
    public function administrator(int $companyId): int
    {
        $select = $this->getConnection()->select()
            ->from($this->getTable('company'), 'super_user_id')
            ->where('entity_id = ?', $companyId);

        return (int) $this->getConnection()->fetchOne($select);
    }

    /**
     * The history of an account, filtered.
     *
     * @param int $creditId
     * @param array $filters
     * @return \Magento\Framework\DB\Select
     */
    private function historySelect(int $creditId, array $filters)
    {
        $select = $this->getConnection()->select()
            ->from($this->getTable(self::HISTORY))
            ->where('company_credit_id = ?', $creditId);
        foreach ($filters as $column => $value) {
            $select->where($this->getConnection()->quoteIdentifier($column) . ' = ?', $value);
        }

        return $select;
    }

    /**
     * Keep the wildcards of LIKE in a searched text as plain characters.
     *
     * @param string $value
     * @return string
     */
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /**
     * Without a search, only companies that use credit are listed.
     *
     * @param \Magento\Framework\DB\Select $select
     * @param string $search
     * @return void
     */
    private function narrow(\Magento\Framework\DB\Select $select, string $search): void
    {
        if ($search === '') {
            $select->where('r.credit_limit > 0 OR r.balance <> 0');

            return;
        }

        $select->where('c.company_name LIKE ?', '%' . $this->escapeLike($search) . '%');
    }
}
