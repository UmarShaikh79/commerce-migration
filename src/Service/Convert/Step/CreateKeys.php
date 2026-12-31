<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Convert\Step;

use CommerceMigration\Service\Convert\Conversion;
use CommerceMigration\Data\Convert\TableKey;
use CommerceMigration\Mapper\Convert\TableKeyMapper;
use CommerceMigration\Service\Convert\Planner;

/**
 * Moves the primary keys and creates the keys of Open Source.
 */
class CreateKeys implements ConversionStepInterface
{
    /** @var \CommerceMigration\Service\Convert\Planner */
    private Planner $planner;

    /** @var \CommerceMigration\Mapper\Convert\TableKeyMapper */
    private TableKeyMapper $mapper;

    /**
     * Takes what the class works with.
     */
    public function __construct(Planner $planner, TableKeyMapper $mapper)
    {
        $this->planner = $planner;
        $this->mapper = $mapper;
    }

    /**
     * Name of the step, as written in the run record.
     */
    public function name(): string
    {
        return 'new keys';
    }

    /**
     * Creates primary keys, then indexes, then foreign keys.
     */
    public function execute(Conversion $conversion): void
    {
        $this->entityKeys($conversion);
        foreach (array_keys($conversion->links()) as $table) {
            $this->tableKeys($conversion, $table);
        }

        foreach (array_keys($conversion->entities) as $entity) {
            $this->tableKeys($conversion, $entity);
        }

        $this->foreignKeys($conversion);
    }

    /**
     * Entity keys.
     */
    private function entityKeys(Conversion $conversion): void
    {
        $database = $conversion->database;
        foreach ($conversion->entities as $entity => $definition) {
            $id = $definition['id'];
            $columns = $database->columns($entity);
            if (str_contains($columns[$id]['extra'], 'auto_increment')) {
                continue;
            }

            $type = $columns[$id]['type'];
            $database->execute(sprintf(
                'ALTER TABLE %s DROP PRIMARY KEY, MODIFY row_id %s NOT NULL,'
                . ' MODIFY %s %s NOT NULL AUTO_INCREMENT, ADD PRIMARY KEY (%3$s)',
                $database->name($entity),
                $columns['row_id']['type'],
                $database->name($id),
                $type
            ));
        }
    }

    /**
     * Table keys.
     */
    private function tableKeys(Conversion $conversion, string $table): void
    {
        $database = $conversion->database;
        $changes = [];
        $link = $conversion->links()[$table] ?? null;
        if ($link !== null && $link['from'] === 'row_id') {
            $column = $database->columns($table)[$link['column']];
            if ($column['nullable']) {
                $changes[] = "MODIFY {$database->name($link['column'])} {$column['type']} NOT NULL DEFAULT '0'";
            }
        }

        $names = [];
        $signatures = [];
        foreach ($database->indexes($table) as $index) {
            $names[$index->getName()] = true;
            $signatures[$this->signature($index)] = true;
        }

        foreach ($this->targetIndexes($conversion, $table) as $key) {
            $name = $key->getType() === TableKey::PRIMARY ? 'PRIMARY' : $key->getName();
            if (isset($names[$name]) || isset($signatures[$this->signature($key)])) {
                continue;
            }

            $columns = implode(', ', array_map([$database, 'name'], $key->getColumns()));
            $changes[] = match ($key->getType()) {
                TableKey::PRIMARY => "ADD PRIMARY KEY ($columns)",
                TableKey::UNIQUE => "ADD UNIQUE KEY {$database->name($name)} ($columns)",
                default => "ADD KEY {$database->name($name)} ($columns)",
            };
            $names[$name] = true;
            $signatures[$this->signature($key)] = true;
        }

        if ($changes !== []) {
            $database->execute('ALTER TABLE ' . $database->name($table) . ' ' . implode(', ', $changes));
        }
    }

    /**
     * Open Source keys for its own tables; the recorded originals for every other table.
     *
     * @return TableKey[]
     */
    private function targetIndexes(Conversion $conversion, string $table): array
    {
        $isForeign = fn (TableKey $key): bool => $key->getType() === TableKey::FOREIGN;
        if (isset($conversion->schema[$table])) {
            $columns = $conversion->database->columns($table);

            return array_filter(
                $conversion->schema[$table],
                fn (TableKey $key) => !$isForeign($key) && array_diff($key->getColumns(), array_keys($columns)) === []
            );
        }

        $keys = [];
        foreach ($conversion->reference['indexes'][$table] ?? [] as $row) {
            $key = $this->planner->newKey($conversion, $this->mapper->map($row));
            if ($key !== null) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    /**
     * Foreign keys.
     */
    private function foreignKeys(Conversion $conversion): void
    {
        $database = $conversion->database;
        $links = $conversion->links();
        $wanted = [];
        foreach ([...array_keys($conversion->entities), ...array_keys($links)] as $table) {
            foreach ($conversion->schema[$table] ?? [] as $key) {
                if ($key->getType() === TableKey::FOREIGN && $database->hasTable($key->getParent())) {
                    $wanted[$this->foreignSignature($key)] ??= $key;
                }
            }
        }

        foreach ($conversion->reference['foreign_keys'] as $row) {
            $key = $this->planner->newKey($conversion, $this->mapper->map($row));
            if ($key === null) {
                continue;
            }

            foreach ($conversion->schema[$key->getTable()] ?? [] as $openSource) {
                if ($openSource->getType() === TableKey::FOREIGN
                    && $this->foreignSignature($openSource) === $this->foreignSignature($key)) {
                    $key = $openSource;
                }
            }

            $wanted[$this->foreignSignature($key)] ??= $key;
        }

        foreach ($database->foreignKeys() as $present) {
            unset($wanted[$this->foreignSignature($present)]);
        }

        foreach ($wanted as $key) {
            $onDelete = str_replace('_', ' ', $key->getOnDelete() === '' ? 'NO ACTION' : $key->getOnDelete());
            $database->execute(sprintf(
                'ALTER TABLE %s ADD CONSTRAINT %s FOREIGN KEY (%s) REFERENCES %s (%s) ON DELETE %s',
                $database->name($key->getTable()),
                $database->name($key->getName()),
                implode(', ', array_map([$database, 'name'], $key->getColumns())),
                $database->name($key->getParent()),
                implode(', ', array_map([$database, 'name'], $key->getParentColumns())),
                $onDelete
            ));
        }
    }

    /**
     * Signature.
     */
    private function signature(TableKey $key): string
    {
        $kind = $key->getType() === TableKey::INDEX ? 'index' : 'unique';

        return $kind . ':' . implode(',', $key->getColumns());
    }

    /**
     * Foreign signature.
     */
    private function foreignSignature(TableKey $key): string
    {
        return $key->getTable() . ':' . implode(',', $key->getColumns()) . '>' . $key->getParent();
    }
}
