<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ResourceModel\Verify;

use CommerceMigration\Data\Verify\ForeignKey;
use CommerceMigration\Data\Verify\TableHash;
use CommerceMigration\ResourceModel\Assess\DatabaseReaderInterface;

/**
 * What one side of a verification can be asked. Table names here are full names, prefix included.
 */
interface VerifyReaderInterface extends DatabaseReaderInterface
{
    /**
     * @return string Server and database, to tell two sides apart.
     */
    public function identity(): string;

    /**
     * @return string[] Parts of the structure that can be listed.
     */
    public function sections(): array;

    /**
     * @param string $section
     * @return string[] One line per object, fields separated by " | ", without the database name.
     */
    public function structure(string $section): array;

    /**
     * @return string[] Base tables.
     */
    public function fullTables(): array;

    public function createStatement(string $table): string;

    /**
     * @return string[] Stored columns, in order.
     */
    public function columns(string $table): array;

    /**
     * @param string $table
     * @param string[] $columns
     * @return TableHash
     */
    public function tableHash(string $table, array $columns): TableHash;

    /**
     * @return string[] Messages of CHECK TABLE other than OK.
     */
    public function checkTable(string $table): array;

    /**
     * @return ForeignKey[]
     */
    public function foreignKeys(): array;

    public function orphanCount(ForeignKey $key): int;

    /**
     * @param string $table Name without prefix, as uniqueKeys() gives it.
     * @return string[] Indexes other than the primary key.
     */
    public function indexNames(string $table): array;

    /**
     * @return array<string, string> Figure name => value, for tables that exist.
     */
    public function totals(): array;
}
