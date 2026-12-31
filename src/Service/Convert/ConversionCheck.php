<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Convert;

use CommerceMigration\Data\Convert\TableKey;
use CommerceMigration\Data\Verify\CheckResult;
use CommerceMigration\ResourceModel\Verify\VerifyReaderInterface;

/**
 * The verification of a converted copy, against the record taken before anything changed.
 */
class ConversionCheck
{
    /**
     * @return CheckResult[]
     */
    public function execute(Conversion $conversion, VerifyReaderInterface $reader, callable $progress): array
    {
        $results = [];
        foreach (['rows', 'removed', 'untouched', 'schema', 'health', 'baseline'] as $layer) {
            $result = $this->$layer($conversion, $reader);
            $progress($result);
            $results[] = $result;
        }

        return $results;
    }

    /** Every row of a changed table joins the same entity and holds the same values as before. */
    private function rows(Conversion $conversion): CheckResult
    {
        $database = $conversion->database;
        $failures = [];
        foreach ($conversion->reference['expected'] as $table => $expected) {
            $columns = implode(', ', array_map([$database, 'name'], $expected['columns']));
            $found = $database->digest("SELECT $columns FROM {$database->name($table)}", $expected['columns']);
            if ($found !== $expected['digest']) {
                [$before] = explode(':', $expected['digest']);
                [$after] = explode(':', $found);
                $failures[] = "$table: expected $before rows with their ids and values, found $after that differ";
            }
        }

        $summary = count($conversion->reference['expected']) . ' changed tables';

        return $this->result('Rows and links', $summary, $failures);
    }

    /** Tables that only lost the rows of removed versions. */
    private function removed(Conversion $conversion): CheckResult
    {
        $database = $conversion->database;
        $failures = [];
        foreach ($conversion->reference['remaining'] as $table => $expected) {
            $found = $database->value('SELECT COUNT(*) FROM ' . $database->name($table));
            if ($found !== $expected) {
                $failures[] = "$table: $expected rows should remain, $found do";
            }
        }

        return $this->result('Removals', count($conversion->reference['remaining']) . ' tables counted', $failures);
    }

    /** Every other table is byte for byte what the verified copy held. */
    private function untouched(Conversion $conversion, VerifyReaderInterface $reader): CheckResult
    {
        $failures = [];
        foreach ($conversion->reference['untouched'] as $table => $digest) {
            if ($reader->tableHash($table, $reader->columns($table))->getDigest() !== $digest) {
                $failures[] = $table . ': changed, though the conversion has no business with it';
            }
        }

        $summary = count($conversion->reference['untouched']) . ' tables compared';

        return $this->result('Other tables', $summary, $failures);
    }

    /**
     * Schema.
     */
    private function schema(Conversion $conversion): CheckResult
    {
        $database = $conversion->database;
        $failures = [];
        $changed = [...array_keys($conversion->entities), ...array_keys($conversion->links())];
        $foreign = [];
        foreach ($database->foreignKeys() as $key) {
            $foreign[$this->foreignSignature($key)] = true;
            if (!$database->hasTable($key->getParent()) || $conversion->isSequence($key->getParent())) {
                $failures[] = $key->getTable() . '.' . $key->getName() . ' points at ' . $key->getParent();
            }
        }

        foreach ($changed as $table) {
            $columns = array_keys($database->columns($table));
            foreach (array_intersect([...Conversion::STAGING, Conversion::OLD], $columns) as $leftover) {
                $failures[] = "$table still has $leftover";
            }

            $indexes = [];
            foreach ($database->indexes($table) as $index) {
                $unique = $index->getType() !== TableKey::INDEX;
                $indexes[(int) $unique . implode(',', $index->getColumns())] = true;
            }

            foreach ($conversion->schema[$table] ?? [] as $key) {
                if (array_diff($key->getColumns(), $columns) !== []) {
                    continue;
                }

                $present = match ($key->getType()) {
                    TableKey::FOREIGN => !$database->hasTable($key->getParent())
                        || isset($foreign[$this->foreignSignature($key)]),
                    TableKey::INDEX => isset($indexes['0' . implode(',', $key->getColumns())])
                        || isset($indexes['1' . implode(',', $key->getColumns())]),
                    default => isset($indexes['1' . implode(',', $key->getColumns())]),
                };
                if (!$present) {
                    $failures[] = "$table lacks the Open Source key {$key->getName()}";
                }
            }
        }

        return $this->result('Schema', count($changed) . ' tables against Open Source', $failures);
    }

    /**
     * Health.
     */
    private function health(Conversion $conversion, VerifyReaderInterface $reader): CheckResult
    {
        $failures = [];
        $changed = [...array_keys($conversion->entities), ...array_keys($conversion->links())];
        foreach ($changed as $table) {
            foreach ($reader->checkTable($table) as $message) {
                $failures[] = $table . ': ' . $message;
            }
        }

        return $this->result('Table health', count($changed) . ' tables checked', $failures);
    }

    /**
     * database.baseline.record: what the converted copy holds, for the next stage to compare before it starts.
     */
    private function baseline(Conversion $conversion, VerifyReaderInterface $reader): CheckResult
    {
        $hashes = [];
        foreach ($reader->fullTables() as $table) {
            $hashes[] = $reader->tableHash($table, $reader->columns($table));
        }

        $result = $this->result('Baseline', count($hashes) . ' tables recorded', []);
        $result->setHashes($hashes);

        return $result;
    }

    /**
     * Foreign signature.
     */
    private function foreignSignature(TableKey $key): string
    {
        return $key->getTable() . ':' . implode(',', $key->getColumns()) . '>' . $key->getParent();
    }

    /**
     * Result.
     */
    private function result(string $name, string $summary, array $failures): CheckResult
    {
        $result = new CheckResult();
        $result->setName($name);
        $result->setSummary($summary);
        $result->setFailures($failures);

        return $result;
    }
}
