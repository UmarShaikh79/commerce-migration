<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Stage;

use CommerceMigration\Exception\VerifyException;
use CommerceMigration\ResourceModel\Verify\VerifyReaderInterface;

/**
 * database.stage.verified: a stage starts only from the data the one before it verified.
 */
class BaselineRecheck
{
    /**
     * @param VerifyReaderInterface $reader
     * @param string $report Report of the earlier stage; its baseline lies beside it.
     * @return void
     * @throws VerifyException
     */
    public function execute(VerifyReaderInterface $reader, string $report): void
    {
        $file = dirname($report) . '/baseline.json';
        $baseline = is_file($file) ? (array) json_decode((string) file_get_contents($file), true) : [];
        if ($baseline === []) {
            throw new VerifyException('The record of the verified database is missing. Make a new copy and convert it again.');
        }

        $tables = $reader->fullTables();
        $changed = array_merge(array_diff(array_keys($baseline), $tables), array_diff($tables, array_keys($baseline)));
        foreach (array_intersect($tables, array_keys($baseline)) as $table) {
            if ($reader->tableHash($table, $reader->columns($table))->getDigest() !== $baseline[$table]['digest']) {
                $changed[] = $table;
            }
        }

        if ($changed !== []) {
            throw new VerifyException('The database has changed since it was verified: '
                . implode(', ', array_slice($changed, 0, 5)) . ' (' . count($changed) . ' tables).');
        }
    }
}
