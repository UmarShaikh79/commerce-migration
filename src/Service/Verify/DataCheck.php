<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Verify;

use CommerceMigration\Data\Verify\TableHash;
use CommerceMigration\Data\Verify\CheckResult;
use CommerceMigration\ResourceModel\Verify\VerifyReaderInterface;

/**
 * Every row is the same, compared by a SHA-256 digest of all stored columns.
 */
class DataCheck implements CopyCheckInterface
{
    public function execute(VerifyReaderInterface $source, VerifyReaderInterface $copy, array $accepted): CheckResult
    {
        $failures = [];
        $hashes = [];
        $rows = 0;
        foreach ($source->fullTables() as $table) {
            $columns = $source->columns($table);
            $expected = $source->tableHash($table, $columns);
            $hashes[] = $expected;
            $rows += $expected->getRows();
            if ($expected->getRows() !== $expected->getHashed()) {
                $failures[] = $table . ': some rows are too large to hash, so the table is not verified';
            }

            try {
                $found = $copy->tableHash($table, $columns);
            } catch (\PDOException $exception) {
                $failures[] = $table . ': cannot be read in the copy';
                continue;
            }

            $failure = $this->difference($expected, $found);
            if ($failure !== '') {
                $failures[] = $failure;
            }
        }

        $result = new CheckResult();
        $result->setName('Data');
        $result->setSummary(count($hashes) . ' tables, ' . $rows . ' rows in the source');
        $result->setFailures($failures);
        $result->setHashes($hashes);

        return $result;
    }

    private function difference(TableHash $expected, TableHash $found): string
    {
        if ($expected->getRows() !== $found->getRows()) {
            return $expected->getTable() . ': ' . $expected->getRows() . ' rows in source, ' . $found->getRows() . ' in copy';
        }

        if ($expected->getDigest() !== $found->getDigest()) {
            return $expected->getTable() . ': same number of rows, different content';
        }

        return '';
    }
}
