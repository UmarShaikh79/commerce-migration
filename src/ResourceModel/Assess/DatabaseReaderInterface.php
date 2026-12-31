<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ResourceModel\Assess;

use CommerceMigration\Data\Assess\DuplicateCount;
use CommerceMigration\Data\Assess\UniqueKey;
use CommerceMigration\Data\Assess\UsageItem;
use CommerceMigration\Data\Assess\VersionCounts;

/**
 * The read-only questions assessment asks a database. Table names are given without prefix.
 */
interface DatabaseReaderInterface
{
    /**
     * @return string[] All tables.
     */
    public function tables(): array;

    /**
     * @return string[] Tables with a row_id column.
     */
    public function rowIdTables(): array;

    /**
     * @param string[] $parents
     * @return string[] Tables with a foreign key to row_id of one of the parents.
     */
    public function rowIdChildren(array $parents): array;

    public function versionCounts(string $table, string $idColumn, int $now): VersionCounts;

    /**
     * @return int Number of rows, counted up to the limit plus one.
     */
    public function countRows(string $table, int $limit): int;

    public function sizeInBytes(): int;

    /**
     * @return UsageItem[] Orders per payment method.
     */
    public function paymentMethods(): array;

    /**
     * @return UsageItem[] Orders per carrier.
     */
    public function shippingCarriers(): array;

    /**
     * @return string[] Codes switched on in any scope, for "payment" or "carriers".
     */
    public function enabledCodes(string $section): array;

    /**
     * @return UniqueKey[] Unique keys other than primary keys.
     */
    public function uniqueKeys(): array;

    /**
     * Counted from the rows themselves, without the index that claims there are no duplicates.
     *
     * @param UniqueKey $key
     * @return DuplicateCount
     */
    public function duplicateCount(UniqueKey $key): DuplicateCount;
}
