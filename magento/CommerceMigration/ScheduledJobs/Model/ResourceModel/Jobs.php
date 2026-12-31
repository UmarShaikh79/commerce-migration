<?php
/**
 * @package CommerceMigration_ScheduledJobs
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledJobs\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * The scheduled jobs.
 */
class Jobs
{
    /** @var \Magento\Framework\App\ResourceConnection */
    private ResourceConnection $resource;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     */
    public function __construct(
        ResourceConnection $resource
    ) {
        $this->resource = $resource;
    }

    /**
     * All the jobs.
     *
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $connection = $this->resource->getConnection();

        return $connection->fetchAll($connection->select()->from($this->table())->order('id'));
    }

    /**
     * Find the jobs.
     *
     * @param int $id
     * @return array<string, mixed>
     */
    public function find(int $id): array
    {
        $connection = $this->resource->getConnection();

        return $connection->fetchRow($connection->select()->from($this->table())->where('id = ?', $id)) ?: [];
    }

    /**
     * Insert the jobs.
     *
     * @param array<string,mixed> $row
     * @return void
     */
    public function insert(array $row): void
    {
        $this->resource->getConnection()->insert($this->table(), $row);
    }

    /**
     * Ran the jobs.
     *
     * @param int $id
     * @param bool $success
     * @return void
     */
    public function ran(int $id, bool $success): void
    {
        $values = ['is_success' => (int) $success, 'last_run_date' => gmdate('Y-m-d H:i:s')];
        $this->resource->getConnection()->update($this->table(), $values, ['id = ?' => $id]);
    }

    /**
     * Delete the jobs.
     *
     * @param int $id
     * @return void
     */
    public function delete(int $id): void
    {
        $this->resource->getConnection()->delete($this->table(), ['id = ?' => $id]);
    }

    /**
     * Table the jobs.
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resource->getTableName('magento_scheduled_operations');
    }
}
