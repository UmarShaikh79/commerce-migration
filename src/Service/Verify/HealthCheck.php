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
 * CHECK TABLE on every table of the copy: pages and indexes.
 */
class HealthCheck implements CopyCheckInterface
{
    public function execute(VerifyReaderInterface $source, VerifyReaderInterface $copy, array $accepted): CheckResult
    {
        $failures = [];
        $tables = $copy->fullTables();
        foreach ($tables as $table) {
            foreach ($copy->checkTable($table) as $message) {
                $failures[] = $table . ': ' . $message;
            }
        }

        $result = new CheckResult();
        $result->setName('Table health');
        $result->setSummary(count($tables) . ' tables of the copy checked');
        $result->setFailures($failures);

        return $result;
    }
}
