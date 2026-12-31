<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Mapper\Verify;

use CommerceMigration\Data\Verify\ForeignKey;

/**
 * Turns the columns of one foreign key into a ForeignKey.
 */
class ForeignKeyMapper
{
    /**
     * @param array<string, mixed> $row With table, name, parent, columns and parent_columns.
     * @return ForeignKey
     */
    public function map(array $row): ForeignKey
    {
        $key = new ForeignKey();
        $key->setTable((string) $row['table']);
        $key->setName((string) $row['name']);
        $key->setParent((string) $row['parent']);
        $key->setColumns((array) $row['columns']);
        $key->setParentColumns((array) $row['parent_columns']);

        return $key;
    }
}
