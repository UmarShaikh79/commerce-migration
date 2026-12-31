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
 * Figures a shop owner would notice are the same.
 */
class TotalsCheck implements CopyCheckInterface
{
    public function execute(VerifyReaderInterface $source, VerifyReaderInterface $copy, array $accepted): CheckResult
    {
        $failures = [];
        $expected = $source->totals();
        $found = $copy->totals();
        foreach ($expected as $name => $value) {
            $other = $found[$name] ?? 'missing';
            if ($other !== $value) {
                $failures[] = $name . ': ' . $value . ' in source, ' . $other . ' in copy';
            }
        }

        $lines = [];
        foreach ($expected as $name => $value) {
            $lines[] = $name . ' ' . $value;
        }

        $result = new CheckResult();
        $result->setName('Business totals');
        $result->setSummary(implode('; ', $lines));
        $result->setFailures($failures);

        return $result;
    }
}
