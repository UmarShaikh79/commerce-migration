<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Convert\Step;

use CommerceMigration\Service\Convert\Conversion;

/**
 * Removes the versions that are not live, and what belongs to them.
 */
class RemoveVersions implements ConversionStepInterface
{
    /**
     * Name of the step, as written in the run record.
     */
    public function name(): string
    {
        return 'remove versions';
    }

    /**
     * Removes older duplicates, bundle and downloadable rows, then the old versions.
     */
    public function execute(Conversion $conversion): void
    {
        $database = $conversion->database;
        $present = [];
        foreach ($database->foreignKeys() as $key) {
            $present[$key->getTable() . '.' . $key->getName()] = true;
        }

        // A key into a non unique entity id would cascade the live version's rows away with an old one.
        foreach ($conversion->reference['foreign_keys'] as $key) {
            $unsafe = isset($conversion->entities[$key['parent']]) && $key['parent_columns'] !== ['row_id'];
            if ($unsafe && isset($present[$key['table'] . '.' . $key['name']])) {
                $table = $database->name($key['table']);
                $database->execute("ALTER TABLE $table DROP FOREIGN KEY " . $database->name($key['name']));
            }
        }

        $this->removeOlderDuplicates($conversion);

        // Bundle and downloadable rows do not cascade by row_id, so they go first.
        foreach ($conversion->links() as $table => $link) {
            if ($link['from'] !== 'row_id' && isset($conversion->reference['removals'][$table])) {
                $name = $database->name($table);
                $database->execute("DELETE t FROM $name t WHERE {$conversion->reference['removals'][$table]}");
            }
        }

        // Rows that were already without a parent: no cascade reaches them.
        foreach ($conversion->reference['orphan_tables'] ?? [] as $table) {
            $name = $database->name($table);
            $database->execute("DELETE t FROM $name t WHERE {$conversion->reference['removals'][$table]}");
        }

        // The same in a converted table, where the database's own key proves what the column holds.
        foreach ($conversion->reference['orphan_versions'] ?? [] as $table => $condition) {
            $name = $database->name($table);
            $database->execute("DELETE t FROM $name t WHERE $condition");
        }

        foreach (array_keys($conversion->entities) as $entity) {
            $name = $database->name($entity);
            $database->execute("DELETE t FROM $name t WHERE NOT {$conversion->live('t', $entity)}");
        }
    }

    /**
     * The newest of each set of duplicated rows stays. MySQL only allows this as a join.
     */
    private function removeOlderDuplicates(Conversion $conversion): void
    {
        $database = $conversion->database;
        foreach ($conversion->reference['duplicates'] as $table => $key) {
            $on = [];
            foreach ($key['columns'] as $column) {
                $on[] = 'n.' . $database->name($column) . ' = t.' . $database->name($column);
            }

            $newest = $database->name($key['newest']);
            $on[] = "n.$newest > t.$newest";
            $name = $database->name($table);
            $database->execute("DELETE t FROM $name t JOIN $name n ON " . implode(' AND ', $on));
        }
    }
}
