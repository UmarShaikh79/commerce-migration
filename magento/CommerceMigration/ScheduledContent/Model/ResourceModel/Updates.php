<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Model\ResourceModel;

use CommerceMigration\ScheduledContent\Data\Change;
use CommerceMigration\ScheduledContent\Data\Update;
use CommerceMigration\ScheduledContent\Mapper\UpdateMapper;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

/**
 * The stored updates and their changes.
 */
class Updates
{
    private const UPDATES = 'commerce_scheduled_update';

    private const CHANGES = 'commerce_scheduled_update_change';

    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /** @var UpdateMapper */
    private UpdateMapper $mapper;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     * @param UpdateMapper $mapper
     */
    public function __construct(ResourceConnection $resource, UpdateMapper $mapper)
    {
        $this->resource = $resource;
        $this->mapper = $mapper;
    }

    /**
     * The newest updates.
     *
     * @return Update[]
     */
    public function all(): array
    {
        $select = $this->db()->select()->from($this->table(self::UPDATES))->order('start_at DESC')->limit(200);

        return array_map([$this->mapper, 'update'], $this->db()->fetchAll($select));
    }

    /**
     * One update.
     *
     * @param int $updateId
     * @return Update|null
     */
    public function find(int $updateId): ?Update
    {
        $select = $this->db()->select()->from($this->table(self::UPDATES))->where('update_id = ?', $updateId);
        $row = $this->db()->fetchRow($select);

        return $row ? $this->mapper->update($row) : null;
    }

    /**
     * Updates to start or to end now, the earliest moment first.
     *
     * @param string $now UTC.
     * @return Update[]
     */
    public function due(string $now): array
    {
        $waiting = $this->db()->quoteInto("(status = 'waiting' AND start_at <= ?)", $now);
        $applied = $this->db()->quoteInto("(status = 'applied' AND end_at <= ?)", $now);
        $select = $this->db()->select()
            ->from($this->table(self::UPDATES))
            ->where("$waiting OR $applied")
            ->order(new \Zend_Db_Expr("IF(status = 'applied', end_at, start_at)"))
            ->order(new \Zend_Db_Expr("IF(status = 'applied', 0, 1)"))
            ->order('update_id');

        return array_map([$this->mapper, 'update'], $this->db()->fetchAll($select));
    }

    /**
     * Stores an update and gives its id.
     *
     * @param Update $update
     * @return int
     */
    public function save(Update $update): int
    {
        $row = [
            'name' => $update->name,
            'description' => $update->description,
            'start_at' => $update->startAt,
            'end_at' => $update->endAt,
            'status' => $update->status,
            'message' => $update->message,
        ];
        if ($update->id !== 0) {
            $this->db()->update($this->table(self::UPDATES), $row, ['update_id = ?' => $update->id]);

            return $update->id;
        }

        $this->db()->insert($this->table(self::UPDATES), $row);

        return (int) $this->db()->lastInsertId($this->table(self::UPDATES));
    }

    /**
     * Removes an update with its changes.
     *
     * @param int $updateId
     * @return void
     */
    public function delete(int $updateId): void
    {
        $this->db()->delete($this->table(self::UPDATES), ['update_id = ?' => $updateId]);
    }

    /**
     * The changes of an update.
     *
     * @param int $updateId
     * @return Change[]
     */
    public function changes(int $updateId): array
    {
        $select = $this->db()->select()
            ->from($this->table(self::CHANGES))
            ->where('update_id = ?', $updateId)
            ->order('change_id');

        return array_map([$this->mapper, 'change'], $this->db()->fetchAll($select));
    }

    /**
     * Adds a change, or replaces the value of the same field.
     *
     * @param Change $change
     * @return void
     */
    public function saveChange(Change $change): void
    {
        $this->db()->insertOnDuplicate($this->table(self::CHANGES), [
            'update_id' => $change->updateId,
            'entity_type' => $change->type,
            'entity_id' => $change->entityId,
            'store_id' => $change->storeId,
            'field' => $change->field,
            'value' => $change->value,
        ], ['value']);
    }

    /**
     * Keeps the value a field had, to put it back later.
     *
     * @param int $changeId
     * @param string|null $oldValue
     * @return void
     */
    public function remember(int $changeId, ?string $oldValue): void
    {
        $where = ['change_id = ?' => $changeId];
        $this->db()->update($this->table(self::CHANGES), ['old_value' => $oldValue], $where);
    }

    /**
     * Removes one change of an update.
     *
     * @param int $updateId
     * @param int $changeId
     * @return void
     */
    public function deleteChange(int $updateId, int $changeId): void
    {
        $where = ['update_id = ?' => $updateId, 'change_id = ?' => $changeId];
        $this->db()->delete($this->table(self::CHANGES), $where);
    }

    /**
     * Other open updates that change the same field of the same thing.
     *
     * @param Change $change
     * @return Update[]
     */
    public function othersChanging(Change $change): array
    {
        $select = $this->db()->select()
            ->from(['u' => $this->table(self::UPDATES)])
            ->join(['c' => $this->table(self::CHANGES)], 'c.update_id = u.update_id', [])
            ->where('u.status IN (?)', [Update::WAITING, Update::APPLIED])
            ->where('u.update_id <> ?', $change->updateId)
            ->where('c.entity_type = ?', $change->type)
            ->where('c.entity_id = ?', $change->entityId)
            ->where('c.store_id = ?', $change->storeId)
            ->where('c.field = ?', $change->field);

        return array_map([$this->mapper, 'update'], $this->db()->fetchAll($select));
    }

    /**
     * Open updates that change one thing.
     *
     * @param string $type
     * @param int $entityId
     * @return Update[]
     */
    public function openFor(string $type, int $entityId): array
    {
        $select = $this->db()->select()
            ->distinct()
            ->from(['u' => $this->table(self::UPDATES)])
            ->join(['c' => $this->table(self::CHANGES)], 'c.update_id = u.update_id', [])
            ->where('u.status IN (?)', [Update::WAITING, Update::APPLIED])
            ->where('c.entity_type = ?', $type)
            ->where('c.entity_id = ?', $entityId)
            ->order('u.start_at');

        return array_map([$this->mapper, 'update'], $this->db()->fetchAll($select));
    }

    /**
     * The database.
     *
     * @return AdapterInterface
     */
    private function db(): AdapterInterface
    {
        return $this->resource->getConnection();
    }

    /**
     * A table name with the shop's prefix.
     *
     * @param string $name
     * @return string
     */
    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }
}
