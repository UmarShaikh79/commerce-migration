<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Verify;

use CommerceMigration\Data\Verify\CheckResult;

/**
 * Writes report.md and the baseline record (row count, highest id and digest per source table).
 */
class VerifyReportWriter
{
    /**
     * @param CheckResult[] $results
     * @param string $outputDir
     * @return string Path of the report.
     */
    public function execute(array $results, string $outputDir): string
    {
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0700, true);
        }

        $lines = ['# Verification', '', 'Taken ' . date('c') . '.'];
        $lines[] = 'It holds only if nothing wrote to either database while it ran.';
        array_push($lines, '', '| Layer | Result | Checked |', '|---|---|---|');
        foreach ($results as $result) {
            $state = $result->getFailures() === [] ? 'passed' : 'FAILED (' . count($result->getFailures()) . ')';
            $lines[] = '| ' . $result->getName() . ' | ' . $state . ' | ' . $result->getSummary() . ' |';
        }

        foreach ($results as $result) {
            $this->section($lines, $result->getName() . ': failures', $result->getFailures());
            $this->section($lines, $result->getName() . ': accepted differences', $result->getAccepted());
            $this->section($lines, $result->getName() . ': problems the source has too', $result->getWarnings());
        }

        file_put_contents($outputDir . '/report.md', implode("\n", $lines) . "\n");
        $this->baseline($results, $outputDir);

        return $outputDir . '/report.md';
    }

    private function section(array &$lines, string $title, array $items): void
    {
        if ($items === []) {
            return;
        }

        array_push($lines, '', '## ' . $title, '');
        foreach ($items as $item) {
            $lines[] = '- ' . $item;
        }
    }

    private function baseline(array $results, string $outputDir): void
    {
        $tables = [];
        foreach ($results as $result) {
            foreach ($result->getHashes() as $hash) {
                $tables[$hash->getTable()] = [
                    'rows' => $hash->getRows(),
                    'highest_id' => $hash->getHighestId(),
                    'digest' => $hash->getDigest(),
                ];
            }
        }

        $json = json_encode($tables, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        file_put_contents($outputDir . '/baseline.json', $json . "\n");
    }
}
