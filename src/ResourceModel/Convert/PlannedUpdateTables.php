<?php
/**
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ResourceModel\Convert;

use CommerceMigration\Data\Convert\PlannedUpdate;

/**
 * The tables of the scheduled changes module, filled before the module is installed. Their definition
 * matches the module's db_schema.xml.
 */
class PlannedUpdateTables
{
    private const UPDATES = 'CREATE TABLE IF NOT EXISTS commerce_scheduled_update ('
        . ' update_id int unsigned NOT NULL AUTO_INCREMENT, name varchar(255) NOT NULL, description text,'
        . ' start_at datetime NOT NULL, end_at datetime DEFAULT NULL,'
        . " status varchar(16) NOT NULL DEFAULT 'waiting', message text, PRIMARY KEY (update_id),"
        . ' KEY COMMERCE_SCHEDULED_UPDATE_STATUS_START_AT (status, start_at)'
        . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';

    private const CHANGES = 'CREATE TABLE IF NOT EXISTS commerce_scheduled_update_change ('
        . ' change_id int unsigned NOT NULL AUTO_INCREMENT, update_id int unsigned NOT NULL,'
        . ' entity_type varchar(32) NOT NULL, entity_id int unsigned NOT NULL,'
        . " store_id smallint unsigned NOT NULL DEFAULT '0', field varchar(128) NOT NULL,"
        . ' value mediumtext, old_value mediumtext, PRIMARY KEY (change_id),'
        . ' UNIQUE KEY COMMERCE_SCHEDULED_UPDATE_CHANGE_FIELD (update_id, entity_type, entity_id, store_id, field),'
        . ' KEY COMMERCE_SCHEDULED_UPDATE_CHANGE_ENTITY (entity_type, entity_id),'
        . ' CONSTRAINT COMMERCE_SCHEDULED_UPDATE_CHANGE_UPDATE_ID FOREIGN KEY (update_id)'
        . ' REFERENCES commerce_scheduled_update (update_id) ON DELETE CASCADE'
        . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';

    /**
     * Writes the updates, replacing what an interrupted run left.
     *
     * @param ConvertDatabase $database
     * @param PlannedUpdate[] $updates
     */
    public function replace(ConvertDatabase $database, array $updates): void
    {
        $database->execute(self::UPDATES);
        $database->execute(self::CHANGES);
        $database->execute('DELETE FROM commerce_scheduled_update');
        foreach (array_values($updates) as $index => $update) {
            $updateId = $index + 1;
            $this->insert($database, 'commerce_scheduled_update', [
                'update_id' => $updateId,
                'name' => $update->name,
                'description' => $update->description,
                'start_at' => $update->startAt,
                'end_at' => $update->endAt,
                'status' => $update->running ? 'applied' : 'waiting',
                'message' => implode(' ', $update->notes),
            ]);
            foreach ($update->changes as $change) {
                $this->insert($database, 'commerce_scheduled_update_change', ['update_id' => $updateId] + $change);
            }
        }
    }

    /**
     * Insert.
     */
    private function insert(ConvertDatabase $database, string $table, array $row): void
    {
        $values = array_map(
            fn ($value) => $value === null ? 'NULL' : $database->quote((string) $value),
            $row
        );
        $database->execute(sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $database->name($table),
            implode(', ', array_map([$database, 'name'], array_keys($row))),
            implode(', ', $values)
        ));
    }
}
