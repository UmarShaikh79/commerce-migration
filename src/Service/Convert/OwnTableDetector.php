<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Convert;

use CommerceMigration\Data\Convert\Detection;
use CommerceMigration\Data\Convert\TableKey;

/**
 * commerce.key.detect: finds the tables of extensions and own code that hold a row_id, or an id that could be
 * one. A table is taken only when the database itself, by a key or by its values, leaves one answer. Read only.
 */
class OwnTableDetector
{
    private const REBUILT = '/_(flat|index|idx|tmp|replica)(_|$)/';

    /** Column names that say which entity an id belongs to. */
    private const NAMED = [
        'catalog_product_entity' => '/(^|_)product_id$/',
        'catalog_category_entity' => '/(^|_)category_id$/',
    ];

    /**
     * Names a module often uses for ids of its own. A column so named is never translated on a guess.
     */
    private const SHARED_NAMES = [
        'page_id' => ['cms_page'],
        'block_id' => ['cms_block'],
        'rule_id' => ['catalogrule', 'salesrule'],
    ];

    /**
     * @param Conversion $conversion
     * @return Detection
     */
    public function execute(Conversion $conversion): Detection
    {
        $detection = new Detection();
        $keys = $this->foreignKeys($conversion);
        $known = array_merge(array_keys($conversion->entities), array_keys($conversion->links()));
        $this->keyed($conversion, $keys, $known, $detection);
        $this->rowIdColumns($conversion, $known, $detection);
        $this->namedColumns($conversion, $keys, $known, $detection);
        $this->sharedNameColumns($conversion, $keys, $known, $detection);

        return $detection;
    }

    /**
     * A key into the row_id of an entity says what a column holds.
     */
    private function keyed(Conversion $conversion, array $keys, array $known, Detection $detection): void
    {
        foreach ($keys as $table => $columns) {
            if (in_array($table, $known, true)) {
                continue;
            }

            foreach ($columns as $column => $key) {
                $this->adoptKeyed($conversion, $table, $column, $key, $detection);
            }
        }
    }

    private function adoptKeyed(
        Conversion $conversion,
        string $table,
        string $column,
        TableKey $key,
        Detection $detection
    ): void {
        $entity = (string) $key->getParent();
        if (!isset($conversion->entities[$entity])) {
            return;
        }

        if ($key->getParentColumns() !== ['row_id']) {
            return;
        }

        if ($detection->has($table)) {
            $detection->block("$table holds more than one row_id column; declare it with --definitions");

            return;
        }

        if ($column !== 'row_id') {
            $detection->translate($entity, $table, $column, 'a key points at ' . $entity . '.row_id');

            return;
        }

        $this->adoptRowId($conversion, $entity, $table, 'a key points at ' . $entity . '.row_id', $detection);
    }

    /**
     * A row_id column without a key is taken when its values fit one entity only.
     */
    private function rowIdColumns(Conversion $conversion, array $known, Detection $detection): void
    {
        $database = $conversion->database;
        foreach ($database->tablesWithColumn('row_id') as $table) {
            if ($detection->has($table)) {
                continue;
            }

            if (!$this->isCandidate($table, $known)) {
                continue;
            }

            if (str_contains($database->columns($table)['row_id']['extra'], 'auto_increment')) {
                continue;
            }

            $this->adoptByValues($conversion, $table, $detection);
        }
    }

    private function adoptByValues(Conversion $conversion, string $table, Detection $detection): void
    {
        $fits = [];
        foreach (array_keys($conversion->entities) as $entity) {
            if ($this->strays($conversion, $table, 'row_id', $entity, 'row_id') === 0) {
                $fits[] = $entity;
            }
        }

        if ($this->filled($conversion, $table, 'row_id') === 0) {
            $detection->note("$table has a row_id column without values; it is left as it is");
            $detection->leave($table);

            return;
        }

        if (count($fits) !== 1) {
            return;
        }

        $this->adoptRowId($conversion, $fits[0], $table, 'every value is a row_id of it and of no other', $detection);
    }

    private function adoptRowId(
        Conversion $conversion,
        string $entity,
        string $table,
        string $reason,
        Detection $detection
    ): void {
        $id = $conversion->entities[$entity]['id'];
        if (isset($conversion->database->columns($table)[$id])) {
            $detection->block("$table has both row_id and $id; say what they hold with --definitions");

            return;
        }

        $detection->addId($entity, $table, $reason);
    }

    /**
     * A column named after a product or category, without a key, holds the entity id as a rule. Where its
     * values say otherwise it is translated, and where they cannot tell the two apart the owner decides.
     */
    private function namedColumns(Conversion $conversion, array $keys, array $known, Detection $detection): void
    {
        foreach (self::NAMED as $entity => $pattern) {
            if (!isset($conversion->entities[$entity])) {
                continue;
            }

            foreach ($this->namedIn($conversion, $pattern) as [$table, $column]) {
                if (!$this->isUnexplained($conversion, $table, $column, $keys, $known)) {
                    continue;
                }

                if ($detection->has($table)) {
                    continue;
                }

                $this->decide($conversion, $entity, $table, $column, $detection);
            }
        }
    }

    private function decide(
        Conversion $conversion,
        string $entity,
        string $table,
        string $column,
        Detection $detection
    ): void {
        $id = $conversion->entities[$entity]['id'];
        $notRowIds = $this->strays($conversion, $table, $column, $entity, 'row_id');
        $notIds = $this->strays($conversion, $table, $column, $entity, $id);
        if ($notIds === 0) {
            $this->decideBoth($conversion, $entity, $table, $column, $notRowIds, $detection);

            return;
        }

        if ($notRowIds === 0) {
            $detection->translate($entity, $table, $column, 'every value is a row_id, not every one an id');

            return;
        }

        if ($notIds <= $notRowIds) {
            $detection->note("$table.$column: $notIds rows match no $entity; kept as the ids they are");

            return;
        }

        $detection->block("$table.$column fits row_id better than $id but not fully; declare it with --definitions");
    }

    /**
     * Every value is an entity id. It matters only if it could also be a row_id that means something else.
     */
    private function decideBoth(
        Conversion $conversion,
        string $entity,
        string $table,
        string $column,
        int $notRowIds,
        Detection $detection
    ): void {
        if ($notRowIds !== 0) {
            return;
        }

        $id = $conversion->entities[$entity]['id'];
        $different = $this->differing($conversion, $table, $column, $entity);
        if ($different === '0') {
            return;
        }

        $detection->block(
            "$table.$column could hold either id ($different rows would differ); declare it under translate or keep"
            . ' in --definitions'
        );
    }

    /**
     * A page, block or rule id without a key stops the run only where it could be a row_id that means another
     * page, block or rule. Otherwise both readings are the same, or the values are not row ids at all.
     */
    private function sharedNameColumns(Conversion $conversion, array $keys, array $known, Detection $detection): void
    {
        foreach ($conversion->database->integerColumns() as [$table, $column]) {
            if (!isset(self::SHARED_NAMES[$column])) {
                continue;
            }

            if (!$this->isUnexplained($conversion, $table, $column, $keys, $known)) {
                continue;
            }

            if ($detection->has($table)) {
                continue;
            }

            $this->askIfItMatters($conversion, $table, $column, $detection);
        }
    }

    private function askIfItMatters(
        Conversion $conversion,
        string $table,
        string $column,
        Detection $detection
    ): void {
        foreach (self::SHARED_NAMES[$column] as $entity) {
            if (!isset($conversion->entities[$entity])) {
                continue;
            }

            if ($this->strays($conversion, $table, $column, $entity, 'row_id') !== 0) {
                continue;
            }

            $different = $this->differing($conversion, $table, $column, $entity);
            if ($different === '0') {
                continue;
            }

            $detection->block(
                "$table.$column could be a row_id of $entity ($different rows would differ); declare it under"
                . ' translate or keep in --definitions'
            );
        }
    }

    /**
     * @return string Rows whose value, read as a row_id, belongs to an id other than the value.
     */
    private function differing(Conversion $conversion, string $table, string $column, string $entity): string
    {
        $database = $conversion->database;
        $id = $database->name($conversion->entities[$entity]['id']);

        return $database->value(
            'SELECT COUNT(*) FROM ' . $database->name($table) . ' t JOIN ' . $database->name($entity)
            . ' p ON p.row_id = t.' . $database->name($column) . " WHERE p.$id <> p.row_id"
        );
    }

    /**
     * @return array<int, array{0: string, 1: string}> Table and column.
     */
    private function namedIn(Conversion $conversion, string $pattern): array
    {
        $found = [];
        foreach ($conversion->database->integerColumns() as [$table, $column]) {
            if (preg_match($pattern, $column) === 1) {
                $found[] = [$table, $column];
            }
        }

        return $found;
    }

    private function isUnexplained(
        Conversion $conversion,
        string $table,
        string $column,
        array $keys,
        array $known
    ): bool {
        if (!$this->isCandidate($table, $known)) {
            return false;
        }

        // Open Source's own tables are keyed by the entity id.
        if (isset($conversion->schema[$table])) {
            return false;
        }

        if (isset($keys[$table][$column])) {
            return false;
        }

        // A table's own counter is no reference, whatever it is called.
        if (str_contains($conversion->database->columns($table)[$column]['extra'], 'auto_increment')) {
            return false;
        }

        foreach ($conversion->entities as $definition) {
            if (($definition['keep'][$table] ?? '') === $column) {
                return false;
            }
        }

        return true;
    }

    private function isCandidate(string $table, array $known): bool
    {
        if (in_array($table, $known, true)) {
            return false;
        }

        return preg_match(self::REBUILT, $table) !== 1;
    }

    /**
     * @return array<string, array<string, TableKey>> Table => column => its key, for keys of one column.
     */
    private function foreignKeys(Conversion $conversion): array
    {
        $found = [];
        foreach ($conversion->database->foreignKeys() as $key) {
            if (count($key->getColumns()) === 1) {
                $found[$key->getTable()][$key->getColumns()[0]] = $key;
            }
        }

        return $found;
    }

    private function filled(Conversion $conversion, string $table, string $column): int
    {
        $database = $conversion->database;

        return (int) $database->value(
            'SELECT COUNT(*) FROM ' . $database->name($table) . ' WHERE ' . $database->name($column) . ' IS NOT NULL'
        );
    }

    private function strays(
        Conversion $conversion,
        string $table,
        string $column,
        string $entity,
        string $parentColumn
    ): int {
        $database = $conversion->database;
        $value = 't.' . $database->name($column);

        return (int) $database->value(
            "SELECT COUNT(*) FROM {$database->name($table)} t WHERE $value IS NOT NULL AND NOT EXISTS"
            . " (SELECT 1 FROM {$database->name($entity)} p WHERE p.{$database->name($parentColumn)} = $value)"
        );
    }
}
