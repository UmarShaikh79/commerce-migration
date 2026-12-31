<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Convert;

use CommerceMigration\Data\Convert\TableKey;
use CommerceMigration\Exception\ConvertException;
use CommerceMigration\ResourceModel\Verify\VerifyReaderInterface;

/**
 * The record taken before the first change: what must be true afterwards, and what the keys looked like.
 */
class ReferenceRecorder
{
    /** @var \CommerceMigration\Service\Convert\Planner */
    private Planner $planner;

    /**
     * Takes what the class works with.
     */
    public function __construct(Planner $planner)
    {
        $this->planner = $planner;
    }

    /**
     * @param Conversion $conversion
     * @param VerifyReaderInterface $reader
     * @param array<string, array<string, mixed>> $baseline The record of the verified copy.
     * @param array<string, string> $removals
     * @return array<string, mixed>
     * @throws ConvertException
     */
    public function execute(
        Conversion $conversion,
        VerifyReaderInterface $reader,
        array $baseline,
        array $removals
    ): array {
        $database = $conversion->database;
        $changed = [...array_keys($conversion->entities), ...array_keys($conversion->links())];
        $untouched = [];
        foreach ($reader->fullTables() as $table) {
            $digest = $reader->tableHash($table, $reader->columns($table))->getDigest();
            if ($digest !== ($baseline[$table]['digest'] ?? null)) {
                throw new ConvertException($table . ' has changed since the copy was verified. Make a new copy.');
            }

            if (!in_array($table, $changed, true) && !isset($removals[$table]) && !$conversion->isSequence($table)
                && $table !== 'eav_attribute') {
                $untouched[$table] = $digest;
            }
        }

        $expected = [];
        foreach ($changed as $table) {
            $wanted = $this->planner->expected($conversion, $table, $removals);
            $expected[$table] = [
                'columns' => $wanted['columns'],
                'digest' => $database->digest($wanted['select'], $wanted['columns']),
            ];
        }

        $remaining = [];
        foreach (array_diff(array_keys($removals), $changed) as $table) {
            $name = $database->name($table);
            $remaining[$table] = $database->value("SELECT COUNT(*) FROM $name t WHERE NOT {$removals[$table]}");
        }

        $foreignKeys = [];
        foreach ($database->foreignKeys() as $key) {
            if (in_array($key->getTable(), $changed, true) || isset($conversion->entities[$key->getParent()])
                || $conversion->isSequence($key->getParent())) {
                $foreignKeys[] = $key->toArray();
            }
        }

        $indexes = [];
        foreach ($changed as $table) {
            $indexes[$table] = array_map(fn (TableKey $key) => $key->toArray(), $database->indexes($table));
        }

        return [
            'removals' => $removals,
            'expected' => $expected,
            'remaining' => $remaining,
            'untouched' => $untouched,
            'foreign_keys' => $foreignKeys,
            'indexes' => $indexes,
        ];
    }
}
