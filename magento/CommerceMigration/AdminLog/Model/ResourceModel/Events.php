<?php
/**
 * @package CommerceMigration_AdminLog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminLog\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * The action log.
 */
class Events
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
     * Latest the events.
     *
     * @param string $user Only this user, when not empty.
     * @return array<int, array<string, mixed>> The newest first.
     */
    public function latest(string $user = ''): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()->from($this->table())->order('log_id DESC')->limit(200);
        if ($user !== '') {
            $select->where('user = ?', $user);
        }

        return $connection->fetchAll($select);
    }

    /**
     * @param array $row
     * @return int The number of the new log line.
     */
    public function insert(array $row): int
    {
        $connection = $this->resource->getConnection();
        $connection->insert($this->table(), $row);

        return (int) $connection->lastInsertId($this->table());
    }

    /**
     * @param array $row
     * @return void
     */
    public function insertChange(array $row): void
    {
        $this->resource->getConnection()->insert($this->changeTable(), $row);
    }

    /**
     * @param int[] $eventIds
     * @return array The changes of each log line, by its number.
     */
    public function changesFor(array $eventIds): array
    {
        if ($eventIds === []) {
            return [];
        }

        $connection = $this->resource->getConnection();
        $select = $connection->select()->from($this->changeTable())
            ->where('event_id IN (?)', $eventIds)->order('id ASC');
        $changes = [];
        foreach ($connection->fetchAll($select) as $row) {
            $changes[(int) $row['event_id']][] = $row;
        }

        return $changes;
    }

    /**
     * Older lines than the last one given, newest first, to walk the whole log.
     *
     * @param string $user
     * @param int $before 0 to start at the newest.
     * @return array
     */
    public function page(string $user, int $before): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()->from($this->table())->order('log_id DESC')->limit(500);
        if ($user !== '') {
            $select->where('user = ?', $user);
        }

        if ($before > 0) {
            $select->where('log_id < ?', $before);
        }

        return $connection->fetchAll($select);
    }

    /**
     * Delete before.
     *
     * @param string $before UTC.
     * @return int How many entries were removed.
     */
    public function deleteBefore(string $before): int
    {
        return (int) $this->resource->getConnection()->delete($this->table(), ['time < ?' => $before]);
    }

    /**
     * Table the events.
     *
     * @return string
     */
    private function changeTable(): string
    {
        return $this->resource->getTableName('magento_logging_event_changes');
    }

    private function table(): string
    {
        return $this->resource->getTableName('magento_logging_event');
    }
}
