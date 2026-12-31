<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Convert;

use CommerceMigration\Data\Convert\TableKey;
use CommerceMigration\ResourceModel\Convert\ConvertDatabase;

/**
 * What one run shares between its steps: the copy, the target keys, the entities and the record taken
 * before anything changed.
 */
class Conversion
{
    /** Temporary column: the row_id a row pointed at before the conversion. */
    public const OLD = 'migration_row_id';

    public const STAGING = ['row_id', 'created_in', 'updated_in'];

    public ConvertDatabase $database;

    /** @var array<string, TableKey[]> Open Source keys per table. */
    public array $schema;

    /** @var array<string, array<string, mixed>> Entity table => definition. */
    public array $entities;

    /** @var array<string, mixed> The record taken before anything changed. */
    public array $reference = [];

    public string $runDir;

    /** @var string[] Tables where the owner chose to keep the newest of duplicated rows. */
    public array $keepNewest = [];

    /** @var int|null The moment that decides what is live; null means now. */
    public ?int $liveAt = null;

    /**
     * Takes what the class works with.
     */
    public function __construct(ConvertDatabase $database, array $schema, array $entities, string $runDir)
    {
        $this->database = $database;
        $exists = fn (string $table): bool => $database->hasTable($table);
        $this->entities = array_filter($entities, $exists, ARRAY_FILTER_USE_KEY);
        $this->schema = $this->present($schema);
        $this->runDir = $runDir;
    }

    /**
     * Keys on columns this database does not have, or towards tables it lacks, cannot be expected of it.
     * Columns the conversion itself adds count as present.
     */
    private function present(array $schema): array
    {
        $links = $this->links();
        $kept = [];
        foreach ($schema as $table => $keys) {
            if (!$this->database->hasTable($table)) {
                continue;
            }

            $columns = array_keys($this->database->columns($table));
            if (isset($links[$table])) {
                $columns[] = $links[$table]['column'];
            }

            $kept[$table] = array_values(array_filter(
                $keys,
                fn (TableKey $key) => array_diff($key->getColumns(), $columns) === []
                    && ($key->getParent() === '' || $this->database->hasTable($key->getParent()))
            ));
        }

        return $kept;
    }

    /**
     * Adds what was detected in this database to the definitions.
     *
     * @param array{add_id?: array, translate?: array} $detected
     */
    public function adopt(array $detected): void
    {
        foreach ($detected['add_id'] ?? [] as $entity => $tables) {
            $this->entities[$entity]['add_id'] = array_values(array_unique(
                array_merge($this->entities[$entity]['add_id'] ?? [], $tables)
            ));
        }

        foreach ($detected['translate'] ?? [] as $entity => $tables) {
            $this->entities[$entity]['translate'] = ($this->entities[$entity]['translate'] ?? []) + $tables;
        }
    }

    /**
     * The tables whose rows gain or change an id.
     *
     * @return array<string, array{entity: string, column: string, from: string}>
     */
    public function links(): array
    {
        $links = [];
        foreach ($this->entities as $entity => $definition) {
            foreach ($definition['add_id'] ?? [] as $table) {
                $links[$table] = ['entity' => $entity, 'column' => $definition['id'], 'from' => 'row_id'];
            }

            foreach ($definition['translate'] ?? [] as $table => $column) {
                $links[$table] = ['entity' => $entity, 'column' => $column, 'from' => $column];
            }
        }

        $own = array_flip($this->reference['own_id'] ?? []);

        return array_filter(
            $links,
            fn (string $table) => $this->database->hasTable($table) && !isset($own[$table]),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * @param string $alias
     * @param string $entity
     * @return string True for the rows that stay: the live version, or the latest one of an id that has none.
     */
    public function live(string $alias, string $entity): string
    {
        $cutoff = (int) $this->reference['cutoff'];
        $live = sprintf('(%1$s.created_in <= %2$d AND %1$s.updated_in > %2$d)', $alias, $cutoff);
        $revived = array_keys($this->revived($entity));

        return $revived === [] ? $live : "($live OR $alias.row_id IN (" . implode(',', $revived) . '))';
    }

    /**
     * @param string $entity
     * @return array<int, int> Row id => entity id, of the ended versions that stay, switched off.
     */
    public function revived(string $entity): array
    {
        return $this->reference['revived'][$entity] ?? [];
    }

    /**
     * @return int Id of the product status attribute, or 0 when this database has no attributes.
     */
    public function statusAttribute(): int
    {
        return $this->attribute('catalog_product', 'status');
    }

    private function attribute(string $type, string $code): int
    {
        if (!$this->database->hasTable('eav_attribute') || !$this->database->hasTable('eav_entity_type')) {
            return 0;
        }

        return (int) $this->database->value(
            'SELECT a.attribute_id FROM eav_attribute a JOIN eav_entity_type t ON t.entity_type_id = a.entity_type_id'
            . ' WHERE a.attribute_code = ' . $this->database->quote($code)
            . ' AND t.entity_type_code = ' . $this->database->quote($type)
        );
    }

    /**
     * Is sequence.
     */
    public function isSequence(string $table): bool
    {
        return in_array($table, array_column($this->entities, 'sequence'), true);
    }

    /**
     * @return array<string, array{table: string, attribute: int, off: int}> How a product or category is
     *         switched off, for the entities whose on and off is an attribute value.
     */
    public function switches(): array
    {
        $switches = [];
        $wanted = [
            'catalog_product_entity' => ['catalog_product', 'status', 'catalog_product_entity_int', 2],
            'catalog_category_entity' => ['catalog_category', 'is_active', 'catalog_category_entity_int', 0],
        ];
        foreach ($wanted as $entity => [$type, $code, $table, $off]) {
            $attribute = $this->attribute($type, $code);
            if ($attribute !== 0) {
                $switches[$entity] = ['table' => $table, 'attribute' => $attribute, 'off' => $off];
            }
        }

        return $switches;
    }

    /**
     * Some Commerce versions key a table by the entity id already, so there is no row_id to translate.
     * Read once, before the first change: afterwards no converted table has a row_id.
     *
     * @return string[]
     */
    public function alreadyKeyedById(): array
    {
        $found = [];
        foreach ($this->entities as $definition) {
            foreach ($definition['add_id'] ?? [] as $table) {
                if (!$this->database->hasTable($table)) {
                    continue;
                }

                $columns = $this->database->columns($table);
                if (!isset($columns['row_id']) && isset($columns[$definition['id']])) {
                    $found[] = $table;
                }
            }
        }

        return $found;
    }
}
