<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Mapper\Assess;

use CommerceMigration\Data\Assess\UniqueKey;

/**
 * Turns the index columns of one unique key into a UniqueKey.
 */
class UniqueKeyMapper
{
    /**
     * @param array<string, mixed> $row With table, name, columns and indexes.
     * @return UniqueKey
     */
    public function map(array $row): UniqueKey
    {
        $key = new UniqueKey();
        $key->setTable((string) $row['table']);
        $key->setName((string) $row['name']);
        $key->setColumns((array) $row['columns']);
        $key->setIndexes((array) $row['indexes']);

        return $key;
    }
}
