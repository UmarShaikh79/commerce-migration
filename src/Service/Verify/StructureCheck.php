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
 * Tables, columns, indexes, keys, views, triggers and routines are the same.
 */
class StructureCheck implements CopyCheckInterface
{
    public function execute(VerifyReaderInterface $source, VerifyReaderInterface $copy, array $accepted): CheckResult
    {
        $failures = [];
        foreach ($source->sections() as $section) {
            $expected = $this->relaxed($section, $source->structure($section), $accepted);
            $found = $this->relaxed($section, $copy->structure($section), $accepted);
            $failures = array_merge($failures, $this->differences($section, $expected, $found));
        }

        $tables = array_intersect($source->fullTables(), $copy->fullTables());
        foreach ($tables as $table) {
            $expected = $this->createLines($source->createStatement($table), $table, $accepted);
            $found = $this->createLines($copy->createStatement($table), $table, $accepted);
            $failures = array_merge($failures, $this->differences('create ' . $table, $expected, $found));
        }

        $result = new CheckResult();
        $result->setName('Structure');
        $result->setSummary(count($source->sections()) . ' sections and ' . count($tables) . ' CREATE TABLE texts');
        $result->setFailures($failures);
        $result->setAccepted(array_map(fn (string $key): string => $key . ' may be non-unique in the copy', $accepted));

        return $result;
    }

    /**
     * @return string[]
     */
    private function differences(string $section, array $expected, array $found): array
    {
        $differences = [];
        foreach (array_diff($expected, $found) as $line) {
            $differences[] = $section . ', only in source: ' . $line;
        }

        foreach (array_diff($found, $expected) as $line) {
            $differences[] = $section . ', only in copy: ' . $line;
        }

        return $differences;
    }

    /**
     * Makes an accepted key look the same whether it is unique or not.
     *
     * @return string[]
     */
    private function relaxed(string $section, array $lines, array $accepted): array
    {
        if ($section === 'indexes') {
            return array_map(fn (string $line): string => $this->relaxedIndex($line, $accepted), $lines);
        }

        if ($section !== 'constraints') {
            return $lines;
        }

        $kept = [];
        foreach ($lines as $line) {
            [$table, $name, $type] = explode(' | ', $line);
            if ($type === 'UNIQUE' && in_array($table . '.' . $name, $accepted, true)) {
                continue;
            }

            $kept[] = $line;
        }

        return $kept;
    }

    private function relaxedIndex(string $line, array $accepted): string
    {
        $fields = explode(' | ', $line);
        if (!in_array($fields[0] . '.' . $fields[1], $accepted, true)) {
            return $line;
        }

        $fields[2] = '*';

        return implode(' | ', $fields);
    }

    /**
     * Line order is ignored: MySQL lists unique keys first. Column order is compared in the columns section.
     *
     * @return string[]
     */
    private function createLines(string $statement, string $table, array $accepted): array
    {
        $statement = preg_replace('/ AUTO_INCREMENT=\d+/', '', $statement);
        foreach ($accepted as $key) {
            [$keyTable, $index] = explode('.', $key, 2);
            if ($keyTable !== $table) {
                continue;
            }

            $statement = str_replace('UNIQUE KEY `' . $index . '`', 'KEY `' . $index . '`', $statement);
        }

        $lines = [];
        foreach (explode("\n", (string) $statement) as $line) {
            $lines[] = rtrim(trim($line), ',');
        }

        return $lines;
    }
}
