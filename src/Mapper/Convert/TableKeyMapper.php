<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Mapper\Convert;

use CommerceMigration\Data\Convert\TableKey;

/**
 * Builds a TableKey from plain values.
 */
class TableKeyMapper
{
    /**
     * @param array<string, mixed> $row With table, name, type, columns and, for foreign keys, the parent.
     * @return TableKey
     */
    public function map(array $row): TableKey
    {
        $key = new TableKey();
        $key->setTable((string) $row['table']);
        $key->setName((string) $row['name']);
        $key->setType((string) $row['type']);
        $key->setColumns(array_values((array) $row['columns']));
        $key->setParent((string) ($row['parent'] ?? ''));
        $key->setParentColumns(array_values((array) ($row['parent_columns'] ?? [])));
        $key->setOnDelete((string) ($row['on_delete'] ?? ''));

        return $key;
    }
}
