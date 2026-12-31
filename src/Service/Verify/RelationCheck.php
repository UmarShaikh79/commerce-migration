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
 * Rows whose parent is missing are counted on both sides.
 */
class RelationCheck implements CopyCheckInterface
{
    public function execute(VerifyReaderInterface $source, VerifyReaderInterface $copy, array $accepted): CheckResult
    {
        $failures = [];
        $warnings = [];
        $keys = $source->foreignKeys();
        foreach ($keys as $key) {
            $name = $key->getTable() . '.' . $key->getName() . ' -> ' . $key->getParent();
            $expected = $source->orphanCount($key);
            try {
                $found = $copy->orphanCount($key);
            } catch (\PDOException $exception) {
                $failures[] = $name . ': cannot be checked in the copy';
                continue;
            }

            if ($expected !== $found) {
                $failures[] = $name . ': ' . $expected . ' rows without a parent in source, ' . $found . ' in copy';
                continue;
            }

            if ($found > 0) {
                $warnings[] = $name . ': ' . $found . ' rows without a parent, in the source too';
            }
        }

        $result = new CheckResult();
        $result->setName('Relations');
        $result->setSummary(count($keys) . ' foreign keys');
        $result->setFailures($failures);
        $result->setWarnings($warnings);

        return $result;
    }
}
