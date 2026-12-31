<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Verify;

use CommerceMigration\Data\Verify\CheckResult;
use CommerceMigration\ResourceModel\Verify\VerifyReaderInterface;

/**
 * Every unique key of the source is counted again from the rows of both sides.
 */
class UniqueKeyCheck implements CopyCheckInterface
{
    public function execute(VerifyReaderInterface $source, VerifyReaderInterface $copy, array $accepted): CheckResult
    {
        $failures = [];
        $warnings = [];
        $keys = $source->uniqueKeys();
        foreach ($keys as $key) {
            $name = $key->getTable() . '.' . $key->getName();
            $expected = $source->duplicateCount($key)->getKeys();
            $inCopy = clone $key;
            $inCopy->setIndexes($copy->indexNames($key->getTable()));
            try {
                $found = $copy->duplicateCount($inCopy)->getKeys();
            } catch (\PDOException $exception) {
                $failures[] = $name . ': cannot be checked in the copy';
                continue;
            }

            if ($expected !== $found) {
                $failures[] = $name . ': ' . $expected . ' duplicated keys in source, ' . $found . ' in copy';
                continue;
            }

            if ($found > 0) {
                $warnings[] = $name . ': ' . $found . ' duplicated keys, in the source too';
            }
        }

        $result = new CheckResult();
        $result->setName('Unique keys');
        $result->setSummary(count($keys) . ' unique keys');
        $result->setFailures($failures);
        $result->setWarnings($warnings);

        return $result;
    }
}
