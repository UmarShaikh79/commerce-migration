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

/**
 * Works out, before anything changes, what will be removed, what each table must look like afterwards and
 * what stands in the way.
 */
class Planner
{
    /**
     * commerce.versions.none_live: an id whose every version has ended, or not begun, keeps its latest one.
     *
     * @param Conversion $conversion
     * @return array<string, array<int, int>> Entity table => row id => entity id.
     */
    public function withoutLiveVersion(Conversion $conversion): array
    {
        $found = [];
        foreach ($conversion->entities as $entity => $definition) {
            $table = $conversion->database->name($entity);
            $id = $conversion->database->name($definition['id']);
            $live = $conversion->live('t', $entity);
            $sql = "SELECT t.row_id AS row_id, t.$id AS id FROM $table t JOIN (SELECT t.$id AS id,"
                . " MAX(t.created_in) AS latest FROM $table t GROUP BY t.$id HAVING SUM($live) = 0) x"
                . " ON x.id = t.$id AND x.latest = t.created_in";
            foreach ($conversion->database->rows($sql) as $row) {
                $found[$entity][(int) $row['row_id']] = (int) $row['id'];
            }
        }

        return $found;
    }

    /**
     * Rows that go with the versions that are not live: the versions, what cascades from them, and the
     * bundle and downloadable rows that hold their row_id.
     *
     * @return array<string, string> Table => condition on the alias t.
     */
    public function removals(Conversion $conversion): array
    {
        $database = $conversion->database;
        $foreignKeys = $database->foreignKeys();
        $found = [];
        $walk = function (string $parent, callable $condition, array $path) use (
            &$walk,
            &$found,
            $foreignKeys,
            $conversion
        ) {
            foreach ($foreignKeys as $key) {
                if (!$this->cascadesFrom($conversion, $key, $parent, $path)) {
                    continue;
                }

                $depth = count($path);
                $columns = $key->getColumns();
                $child = $this->exists($conversion, $columns, $parent, $key->getParentColumns(), $condition, $depth);
                $found[$key->getTable()][] = $child('t');
                $walk($key->getTable(), $child, [...$path, $key->getTable()]);
            }
        };

        foreach ($conversion->entities as $entity => $definition) {
            $gone = fn (string $alias): string => 'NOT ' . $conversion->live($alias, $entity);
            $found[$entity][] = $gone('t');
            $walk($entity, $gone, [$entity]);
            foreach ($definition['translate'] ?? [] as $table => $column) {
                if (!$database->hasTable($table)) {
                    continue;
                }

                $linked = $this->exists($conversion, [$column], $entity, ['row_id'], $gone, 1);
                $found[$table][] = $linked('t');
                $walk($table, $linked, [$entity, $table]);
            }
        }

        foreach ($this->duplicateKeys($conversion) as $table => $key) {
            $found[$table][] = $this->olderRow($conversion, $table, $key);
        }

        foreach ($this->orphanVersions($conversion) as $table => $conditions) {
            $found[$table] = array_merge($found[$table] ?? [], $conditions);
        }

        foreach ($this->orphanRemovals($conversion) as $table => $conditions) {
            $found[$table] = array_merge($found[$table] ?? [], $conditions);
        }

        return array_map(fn (array $conditions) => '(' . implode(' OR ', array_unique($conditions)) . ')', $found);
    }

    /**
     * For each table where the owner chose to keep the newest row: the columns that make two rows duplicates,
     * in the names they have before the conversion, and the column that says which row is newer.
     *
     * @return array<string, array{columns: string[], newest: string}>
     * @throws ConvertException
     */
    public function duplicateKeys(Conversion $conversion): array
    {
        $found = [];
        foreach ($conversion->keepNewest as $table) {
            $found[$table] = $this->duplicateKey($conversion, $table);
        }

        return $found;
    }

    /**
     * The rows and columns a table should hold afterwards, computed from what it holds now.
     *
     * @return array{select: string, columns: string[]}
     */
    public function expected(Conversion $conversion, string $table, array $removals): array
    {
        $database = $conversion->database;
        $columns = array_keys($database->columns($table));
        $where = isset($removals[$table]) ? ' WHERE NOT ' . $removals[$table] : '';
        if (isset($conversion->entities[$table])) {
            $columns = array_values(array_diff($columns, Conversion::STAGING));
            $revived = array_keys($conversion->revived($table));
            $select = implode(', ', array_map(
                fn ($column) => $column === 'is_active' && $revived !== []
                    ? 'IF(t.row_id IN (' . implode(',', $revived) . '), 0, t.is_active) AS is_active'
                    : 't.' . $database->name($column),
                $columns
            ));

            return ['select' => "SELECT $select FROM {$database->name($table)} t$where", 'columns' => $columns];
        }

        $link = $conversion->links()[$table];
        $idColumn = $conversion->entities[$link['entity']]['id'];
        $columns = array_values(array_diff($columns, ['row_id']));
        if (!in_array($link['column'], $columns, true)) {
            $columns[] = $link['column'];
        }

        $select = [];
        foreach ($columns as $column) {
            $source = $column === $link['column'] ? 'p.' . $database->name($idColumn) : 't.' . $database->name($column);
            if ($column === 'value') {
                $source = $this->revivedDisabled($conversion, $table, $source);
            }

            $select[] = $source . ' AS ' . $database->name($column);
        }

        $select = 'SELECT ' . implode(', ', $select) . ' FROM ' . $database->name($table) . ' t LEFT JOIN '
            . $database->name($link['entity']) . ' p ON p.row_id = t.' . $database->name($link['from']) . $where;

        return ['select' => $select, 'columns' => $columns];
    }

    /**
     * @return string[] Everything that stops the conversion. Nothing has been changed when this runs.
     */
    public function blockers(Conversion $conversion, array $removals): array
    {
        return [
            ...$this->versionBlockers($conversion),
            ...$this->unknownRowIds($conversion),
            ...$this->unmatchedBlockers($conversion, $removals),
            ...$this->uniqueBlockers($conversion, $removals),
            ...$this->orphanBlockers($conversion, $removals),
        ];
    }

    /**
     * The key as it should exist after the conversion, or null when it goes.
     */
    public function newKey(Conversion $conversion, TableKey $key): ?TableKey
    {
        if (array_intersect($key->getColumns(), ['created_in', 'updated_in']) !== []) {
            return null;
        }

        $columns = $key->getColumns();
        $link = $conversion->links()[$key->getTable()] ?? null;
        $own = $conversion->entities[$key->getTable()]['id'] ?? null;
        $replacement = $own ?? ($link['column'] ?? null);
        if ($replacement !== null) {
            $columns = array_map(fn ($column) => $column === 'row_id' ? $replacement : $column, $columns);
        }

        $new = clone $key;
        $new->setColumns(array_values(array_unique($columns)));
        if ($key->getType() !== TableKey::FOREIGN) {
            return $new;
        }

        foreach ($conversion->entities as $entity => $definition) {
            if ($key->getParent() !== $entity && $key->getParent() !== $definition['sequence']) {
                continue;
            }

            // The entity table's key into its own sequence has nothing left to point at.
            if ($key->getTable() === $entity && $key->getParent() === $definition['sequence']) {
                return null;
            }

            $new->setParent($entity);
            $new->setParentColumns([$definition['id']]);
        }

        return $new;
    }

    /**
     * Cascades from.
     */
    private function cascadesFrom(Conversion $conversion, TableKey $key, string $parent, array $path): bool
    {
        if ($key->getParent() !== $parent || $key->getOnDelete() !== 'CASCADE') {
            return false;
        }

        if (in_array($key->getTable(), $path, true)) {
            return false;
        }

        // Keys into a non unique entity id are dropped before versions are removed, so nothing cascades.
        return !isset($conversion->entities[$parent]) || $key->getParentColumns() === ['row_id'];
    }

    /**
     * Duplicate key.
     */
    private function duplicateKey(Conversion $conversion, string $table): array
    {
        $link = $conversion->links()[$table] ?? null;
        if ($link === null) {
            throw new ConvertException('--keep-newest applies to tables that gain an entity id, not to ' . $table);
        }

        $primary = [];
        foreach ($conversion->database->indexes($table) as $index) {
            if ($index->getType() === TableKey::PRIMARY) {
                $primary = $index->getColumns();
            }
        }

        if (count($primary) !== 1) {
            throw new ConvertException($table . ' has no single primary column to tell which row is newer.');
        }

        foreach ($conversion->schema[$table] ?? [] as $key) {
            if ($key->getType() !== TableKey::UNIQUE || !in_array($link['column'], $key->getColumns(), true)) {
                continue;
            }

            $columns = array_map(
                fn (string $column): string => $column === $link['column'] ? $link['from'] : $column,
                $key->getColumns()
            );

            return ['columns' => $columns, 'newest' => $primary[0]];
        }

        throw new ConvertException($table . ' has no Open Source unique key, so no row of it is a duplicate.');
    }

    /**
     * @param array{columns: string[], newest: string} $key
     */
    private function olderRow(Conversion $conversion, string $table, array $key): string
    {
        $database = $conversion->database;
        $on = [];
        foreach ($key['columns'] as $column) {
            $on[] = 'n.' . $database->name($column) . ' = t.' . $database->name($column);
        }

        $newest = $database->name($key['newest']);
        $on[] = "n.$newest > t.$newest";

        return 'EXISTS (SELECT 1 FROM ' . $database->name($table) . ' n WHERE ' . implode(' AND ', $on) . ')';
    }

    /**
     * Exists.
     */
    private function exists(
        Conversion $conversion,
        array $columns,
        string $parent,
        array $parentColumns,
        callable $condition,
        int $depth
    ): callable {
        $database = $conversion->database;

        return function (string $alias) use ($database, $columns, $parent, $parentColumns, $condition, $depth): string {
            $inner = 'r' . $depth . ($alias === 't' ? '' : '_' . $alias);
            $on = [];
            foreach ($columns as $position => $column) {
                $parentColumn = $database->name($parentColumns[$position]);
                $on[] = "$inner.$parentColumn = $alias." . $database->name($column);
            }

            return 'EXISTS (SELECT 1 FROM ' . $database->name($parent) . ' ' . $inner . ' WHERE '
                . implode(' AND ', $on) . ' AND ' . $condition($inner) . ')';
        };
    }

    /**
     * Version blockers.
     */
    private function versionBlockers(Conversion $conversion): array
    {
        $blockers = [];
        foreach ($conversion->entities as $entity => $definition) {
            $table = $conversion->database->name($entity);
            $id = $conversion->database->name($definition['id']);
            $live = $conversion->live('t', $entity);
            $many = $conversion->database->value(
                "SELECT COUNT(*) FROM (SELECT t.$id FROM $table t WHERE $live GROUP BY t.$id HAVING COUNT(*) > 1) x"
            );
            if ($many !== '0') {
                $blockers[] = "$entity: $many ids have more than one live version";
            }

        }

        return $blockers;
    }

    /**
     * Unknown row ids.
     */
    private function unknownRowIds(Conversion $conversion): array
    {
        $database = $conversion->database;
        $known = [...array_keys($conversion->entities), ...array_keys($conversion->links())];
        $blockers = [];
        foreach ($database->foreignKeys() as $key) {
            $isStaging = isset($conversion->entities[$key->getParent()]) && $key->getParentColumns() === ['row_id'];
            if ($isStaging && !in_array($key->getTable(), $known, true)) {
                $blockers[] = $key->getTable() . ' points at ' . $key->getParent() . '.row_id and is in no definition';
            }
        }

        foreach ($database->tablesWithColumn('row_id') as $table) {
            // Flat and index tables are rebuilt; a row_id that numbers its own rows is not a staging key.
            $own = str_contains($database->columns($table)['row_id']['extra'], 'auto_increment');
            if ($own || preg_match('/_(flat|index|idx|tmp|replica)(_|$)/', $table) === 1) {
                continue;
            }

            if (in_array($table, $known, true)) {
                continue;
            }

            $filled = 'SELECT COUNT(*) FROM ' . $database->name($table) . ' WHERE row_id IS NOT NULL';
            if ($database->value($filled) === '0') {
                continue;
            }

            $blockers[] = $table . ' has a row_id column that is in no definition' . $this->fits($conversion, $table);
        }

        return $blockers;
    }

    /**
     * A translated value that matches no row_id would be lost, so it stops the conversion.
     */
    private function unmatchedBlockers(Conversion $conversion, array $removals): array
    {
        $database = $conversion->database;
        $blockers = [];
        foreach ($conversion->links() as $table => $link) {
            $where = isset($removals[$table]) ? ' AND NOT ' . $removals[$table] : '';
            $from = 't.' . $database->name($link['from']);
            $count = $database->value(
                "SELECT COUNT(*) FROM {$database->name($table)} t WHERE $from IS NOT NULL AND NOT EXISTS"
                . " (SELECT 1 FROM {$database->name($link['entity'])} p WHERE p.row_id = $from)$where"
            );
            if ($count !== '0') {
                $blockers[] = "$table: $count rows hold a {$link['from']} that is no row_id of {$link['entity']}";
            }

            $types = $conversion->entities[$link['entity']]['types'][$table] ?? [];
            if ($types === []) {
                continue;
            }

            $list = implode(', ', array_map([$database, 'quote'], $types));
            $count = $database->value(
                "SELECT COUNT(*) FROM {$database->name($table)} t WHERE EXISTS (SELECT 1 FROM"
                . " {$database->name($link['entity'])} p WHERE p.row_id = $from AND p.type_id NOT IN ($list))$where"
            );
            if ($count !== '0') {
                $blockers[] = "$table: $count rows point at a product that is not " . implode(' or ', $types)
                    . ' (add the type with --definitions if it builds on one)';
            }
        }

        return $blockers;
    }

    /**
     * Unique blockers.
     */
    private function uniqueBlockers(Conversion $conversion, array $removals): array
    {
        $database = $conversion->database;
        $blockers = [];
        foreach ([...array_keys($conversion->entities), ...array_keys($conversion->links())] as $table) {
            $expected = $this->expected($conversion, $table, $removals);
            foreach ($conversion->schema[$table] ?? [] as $key) {
                if (!in_array($key->getType(), [TableKey::PRIMARY, TableKey::UNIQUE], true)
                    || array_diff($key->getColumns(), $expected['columns']) !== []) {
                    continue;
                }

                $columns = implode(', ', array_map([$database, 'name'], $key->getColumns()));
                $isFilled = fn (string $column): string => $database->name($column) . ' IS NOT NULL';
                $filled = implode(' AND ', array_map($isFilled, $key->getColumns()));
                $count = $database->value(
                    "SELECT COUNT(*) FROM (SELECT $columns FROM ({$expected['select']}) e WHERE $filled"
                    . " GROUP BY $columns HAVING COUNT(*) > 1) d"
                );
                if ($count !== '0') {
                    $blockers[] = "$table: $count sets of rows would break the unique key {$key->getName()}";
                }
            }
        }

        return $blockers;
    }

    /**
     * Orphan blockers.
     */
    private function orphanBlockers(Conversion $conversion, array $removals): array
    {
        $database = $conversion->database;
        $links = $conversion->links();
        $blockers = [];
        foreach ($this->newForeignKeys($conversion) as $key) {
            $table = $key->getTable();
            $changed = isset($conversion->entities[$table]) || isset($links[$table]);
            $child = $changed
                ? $this->expected($conversion, $table, $removals)['select']
                : 'SELECT * FROM ' . $database->name($table) . ' t'
                    . (isset($removals[$table]) ? ' WHERE NOT ' . $removals[$table] : '');
            $parent = $database->name($key->getParent()) . ' p';
            $live = isset($conversion->entities[$key->getParent()])
                ? ' AND ' . $conversion->live('p', $key->getParent())
                : '';
            $column = $database->name($key->getColumns()[0]);
            $count = $database->value(
                "SELECT COUNT(*) FROM ($child) c WHERE c.$column IS NOT NULL AND NOT EXISTS (SELECT 1 FROM $parent"
                . " WHERE p.{$database->name($key->getParentColumns()[0])} = c.$column$live)"
            );
            if ($count !== '0') {
                $blockers[] = "$table: $count rows have no {$key->getParent()} for the key {$key->getName()}";
            }
        }

        return $blockers;
    }

    /**
     * Foreign keys that will be created on changed tables or towards a staged entity.
     *
     * @return TableKey[]
     */
    private function newForeignKeys(Conversion $conversion): array
    {
        $links = $conversion->links();
        $candidates = [];
        foreach ($conversion->database->foreignKeys() as $key) {
            $new = $this->newKey($conversion, $key);
            if ($new === null) {
                continue;
            }

            if ($new->getParent() !== $key->getParent() || isset($conversion->entities[$new->getParent()])) {
                $candidates[] = $new;
            }
        }

        foreach ([...array_keys($conversion->entities), ...array_keys($links)] as $table) {
            foreach ($conversion->schema[$table] ?? [] as $key) {
                if ($key->getType() === TableKey::FOREIGN && isset($conversion->entities[$key->getParent()])) {
                    $candidates[] = $key;
                }
            }
        }

        $unique = [];
        foreach ($candidates as $key) {
            if (count($key->getColumns()) === 1) {
                $unique[$key->getTable() . ' ' . $key->getColumns()[0] . ' ' . $key->getParent()] = $key;
            }
        }

        return array_values($unique);
    }

    /**
     * commerce.dependency.orphan: a row whose product, category or page is gone, under a key that would have
     * deleted it with its parent. Only in tables that are otherwise left as they are, so that a wrong definition
     * stops the run instead of removing rows.
     *
     * @param Conversion $conversion
     * @return array<string, string[]> Table => conditions that match its orphans.
     */
    public function orphanRemovals(Conversion $conversion): array
    {
        $changed = [...array_keys($conversion->entities), ...array_keys($conversion->links())];
        $found = [];
        foreach ($this->newForeignKeys($conversion) as $key) {
            $parent = $key->getParent();
            if (in_array($key->getTable(), $changed, true) || $key->getOnDelete() !== 'CASCADE'
                || !isset($conversion->entities[$parent])) {
                continue;
            }

            $database = $conversion->database;
            $column = 't.' . $database->name($key->getColumns()[0]);
            $found[$key->getTable()][] = "($column IS NOT NULL AND NOT EXISTS (SELECT 1 FROM "
                . $database->name($parent) . ' o WHERE o.' . $database->name($key->getParentColumns()[0])
                . " = $column AND " . $conversion->live('o', $parent) . '))';
        }

        return $found;
    }

    /**
     * commerce.dependency.orphan, in a table that is converted: a row whose version is gone, although the
     * database's own cascading key says it goes with it. The key proves what the column holds, so the row can
     * go, with approval. Without such a key the orphan stops the run.
     *
     * @param Conversion $conversion
     * @return array<string, string[]> Table => conditions that match its orphans.
     */
    public function orphanVersions(Conversion $conversion): array
    {
        $database = $conversion->database;
        $links = $conversion->links();
        $found = [];
        foreach ($database->foreignKeys() as $key) {
            $table = $key->getTable();
            $link = $links[$table] ?? null;
            if ($link === null || $key->getColumns() !== [$link['from']]) {
                continue;
            }

            if ($key->getParent() !== $link['entity'] || $key->getParentColumns() !== ['row_id']) {
                continue;
            }

            if ($key->getOnDelete() !== 'CASCADE') {
                continue;
            }

            $column = 't.' . $database->name($link['from']);
            $found[$table][] = "($column IS NOT NULL AND NOT EXISTS (SELECT 1 FROM "
                . $database->name($link['entity']) . " o WHERE o.row_id = $column))";
        }

        return $found;
    }

    private function revivedDisabled(Conversion $conversion, string $table, string $value): string
    {
        foreach ($conversion->switches() as $entity => $switch) {
            $revived = array_keys($conversion->revived($entity));
            if ($switch['table'] !== $table || $revived === []) {
                continue;
            }

            return "IF(t.attribute_id = {$switch['attribute']} AND t.row_id IN (" . implode(',', $revived)
                . "), {$switch['off']}, $value)";
        }

        return $value;
    }

    /**
     * Which entities every value of an unknown row_id column could belong to, to help the owner declare it.
     */
    private function fits(Conversion $conversion, string $table): string
    {
        $database = $conversion->database;
        $name = $database->name($table);

        $found = [];
        foreach (array_keys($conversion->entities) as $entity) {
            $strays = $database->value(
                "SELECT COUNT(*) FROM $name t WHERE t.row_id IS NOT NULL AND NOT EXISTS"
                . ' (SELECT 1 FROM ' . $database->name($entity) . ' p WHERE p.row_id = t.row_id)'
            );
            if ($strays === '0') {
                $found[] = $entity;
            }
        }

        return $found === []
            ? ' (its values are no row_id of any staged entity)'
            : ' (every value is a row_id of ' . implode(' or ', $found) . '; declare it with --definitions)';
    }
}
