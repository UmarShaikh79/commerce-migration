<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Mapper\Verify;

use CommerceMigration\Data\Verify\TableHash;

/**
 * Turns a hash row into a TableHash.
 */
class TableHashMapper
{
    /**
     * @param array<string, mixed> $row
     * @return TableHash
     */
    public function map(array $row): TableHash
    {
        $hash = new TableHash();
        $hash->setTable((string) $row['table']);
        $hash->setRows((int) $row['rows_total']);
        $hash->setHashed((int) $row['rows_hashed']);
        $hash->setDigest($row['digest_sum'] . ':' . $row['digest_xor']);
        $hash->setHighestId((string) ($row['highest_id'] ?? ''));

        return $hash;
    }
}
