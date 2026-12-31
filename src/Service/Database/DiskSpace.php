<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Database;

use CommerceMigration\ResourceModel\Convert\ConvertDatabase;

/**
 * database.preflight.disk: a stage that rewrites tables needs room for them.
 */
class DiskSpace
{
    /** An estimate until a rehearsal measures it. */
    private const TIMES = 3;

    /**
     * @param ConvertDatabase $database
     * @return string Why the stage may not start, or nothing.
     */
    public function problem(ConvertDatabase $database): string
    {
        $free = $this->freeBytes($database->value('SELECT @@datadir'));
        if ($free === null) {
            return '';
        }

        $needed = self::TIMES * (int) $database->value(
            'SELECT COALESCE(SUM(data_length + index_length), 0) FROM information_schema.tables'
            . ' WHERE table_schema = DATABASE()'
        );

        return $free >= $needed ? '' : sprintf(
            'Too little disk space: %.1f GB free where MySQL keeps its data, %.1f GB needed.',
            $free / 1e9,
            $needed / 1e9
        );
    }

    /**
     * Null when the folder is on another machine or cannot be seen, so the space is not known.
     */
    protected function freeBytes(string $folder): ?float
    {
        $free = is_dir($folder) ? disk_free_space($folder) : false;

        return $free === false ? null : $free;
    }
}
