<?php
/**
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ResourceModel\Convert;

/**
 * Reads the row versions of a Commerce database.
 */
class RowVersions
{
    /**
     * @return array<int, array<string, mixed>> Commerce's updates by id.
     */
    public function updates(ConvertDatabase $database): array
    {
        $updates = [];
        foreach ($database->rows('SELECT * FROM staging_update') as $row) {
            $updates[(int) $row['id']] = $row;
        }

        return $updates;
    }

    /**
     * @return array<int, array<string, mixed>> Versions that begin after the moment, the earliest first.
     */
    public function after(ConvertDatabase $database, string $table, int $moment): array
    {
        $name = $database->name($table);

        return $database->rows("SELECT * FROM $name WHERE created_in > $moment ORDER BY created_in")
            ->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * @return array<string, mixed>|null The version of the same entity just before the given one.
     */
    public function before(ConvertDatabase $database, string $table, string $id, int $entityId, int $createdIn): ?array
    {
        $row = $database->rows(sprintf(
            'SELECT * FROM %s WHERE %s = %d AND created_in < %d ORDER BY created_in DESC LIMIT 1',
            $database->name($table),
            $database->name($id),
            $entityId,
            $createdIn
        ))->fetch(\PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * @return array<int, array{attribute_code: string, store_id: int|string, value: mixed}> Attribute values
     *         of one version, from one value table.
     */
    public function attributeValues(ConvertDatabase $database, string $table, string $entityType, int $rowId): array
    {
        $sql = 'SELECT a.attribute_code, v.store_id, v.value FROM ' . $database->name($table) . ' v'
            . ' JOIN eav_attribute a ON a.attribute_id = v.attribute_id'
            . ' JOIN eav_entity_type t ON t.entity_type_id = a.entity_type_id'
            . ' AND t.entity_type_code = ' . $database->quote($entityType)
            . " WHERE v.row_id = $rowId";

        return $database->rows($sql)->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * @param string[] $columns
     * @return array<int, array<int, mixed>> What one version holds in a related table, in a fixed order.
     */
    public function related(ConvertDatabase $database, string $table, string $link, int $rowId, array $columns): array
    {
        $list = implode(', ', array_map([$database, 'name'], $columns));
        $sql = "SELECT $list FROM {$database->name($table)} WHERE {$database->name($link)} = $rowId ORDER BY $list";

        return $database->rows($sql)->fetchAll(\PDO::FETCH_NUM);
    }
}
