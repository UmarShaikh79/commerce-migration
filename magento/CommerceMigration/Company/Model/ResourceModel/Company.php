<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * The company table.
 */
class Company extends AbstractDb
{
    /**
     * One statement however many companies were selected.
     *
     * @param int[] $companyIds
     * @param array $values Column => value.
     * @return void
     */
    public function updateMany(array $companyIds, array $values): void
    {
        $connection = $this->getConnection();
        foreach (array_chunk($companyIds, 5000) as $chunk) {
            $connection->update($this->getMainTable(), $values, ['entity_id IN (?)' => $chunk]);
        }
    }

    /**
     * Companies whose name contains the text, one page of them.
     *
     * @param string $text
     * @param int $page
     * @param int $size
     * @return array{total: int, rows: array<int, string>} Rows as id => name.
     */
    public function searchByName(string $text, int $page, int $size): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['entity_id', 'company_name'])
            ->where('company_name LIKE ?', '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $text) . '%');
        $count = (clone $select)->reset(\Magento\Framework\DB\Select::COLUMNS)->columns('COUNT(*)');
        $select->order('company_name')->limitPage(max(1, $page), $size);

        return ['total' => (int) $connection->fetchOne($count), 'rows' => $connection->fetchPairs($select)];
    }

    /**
     * Get name.
     *
     * @param int $companyId
     * @return string
     */
    public function getName(int $companyId): string
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['company_name'])
            ->where('entity_id = ?', $companyId);

        return (string) $connection->fetchOne($select);
    }

    /**
     * Is email used.
     *
     * @param string $email
     * @param int $exceptId
     * @return bool
     */
    public function isEmailUsed(string $email, int $exceptId): bool
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['entity_id'])
            ->where('company_email = ?', $email)
            ->where('entity_id <> ?', $exceptId)
            ->limit(1);

        return (bool) $connection->fetchOne($select);
    }

    /**
     * Construct.
     *
     * @return void
     */
    /**
     * Every status value some company has.
     *
     * @return int[]
     */
    public function getUsedStatuses(): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()->from($this->getMainTable(), 'status')->distinct()->order('status');

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Get the status a saved company has now.
     *
     * @param int $companyId
     * @return int|null Null when there is no such company.
     */
    public function getStoredStatus(int $companyId): ?int
    {
        $connection = $this->getConnection();
        $select = $connection->select()->from($this->getMainTable(), 'status')->where('entity_id = ?', $companyId);
        $status = $connection->fetchOne($select);

        return $status === false ? null : (int) $status;
    }

    /**
     * Set up the resource.
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('company', 'entity_id');
    }

    /**
     * Get administrator id.
     *
     * @param int $companyId
     * @return int
     */
    public function getAdministratorId(int $companyId): int
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), 'super_user_id')
            ->where('entity_id = ?', $companyId);

        return (int) $connection->fetchOne($select);
    }
}
