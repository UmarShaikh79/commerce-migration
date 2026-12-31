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
 * Gives every linked row the id of its entity, in batches.
 */
class FillIds implements ConversionStepInterface
{
    private const BATCH = 20000;

    /**
     * Name of the step, as written in the run record.
     */
    public function name(): string
    {
        return 'fill ids';
    }

    /**
     * Adds or translates the id column from the saved row_id.
     */
    public function execute(Conversion $conversion): void
    {
        $database = $conversion->database;
        $old = Conversion::OLD;
        foreach ($conversion->links() as $table => $link) {
            $name = $database->name($table);
            $id = $conversion->entities[$link['entity']]['id'];
            $target = $link['from'] === 'row_id' ? $id : $link['column'];
            $this->prepareColumn($conversion, $table, $target, $database->columns($link['entity'])[$id]['type']);

            $first = (int) $database->value("SELECT COALESCE(MIN($old), 0) FROM $name");
            $last = (int) $database->value("SELECT COALESCE(MAX($old), -1) FROM $name");
            for ($from = $first; $from <= $last; $from += self::BATCH) {
                $to = $from + self::BATCH - 1;
                $database->execute(
                    "UPDATE $name t JOIN {$database->name($link['entity'])} p ON p.row_id = t.$old"
                    . " SET t.{$database->name($target)} = p.{$database->name($id)}"
                    . " WHERE t.$old BETWEEN $from AND $to"
                );
            }
        }
    }

    /**
     * Adds the id column, or gives an own table's column the type of the id it now holds: a row_id is often
     * a smaller number than the entity id, which would not fit and could not carry a key.
     */
    private function prepareColumn(Conversion $conversion, string $table, string $column, string $type): void
    {
        $database = $conversion->database;
        $name = $database->name($table);
        $current = $database->columns($table)[$column] ?? null;
        if ($current === null) {
            $database->execute("ALTER TABLE $name ADD COLUMN {$database->name($column)} $type NULL");

            return;
        }

        // Open Source's own tables are shaped by its schema.
        if (isset($conversion->schema[$table])) {
            return;
        }

        if ($current['type'] === $type) {
            return;
        }

        $definition = $type . ($current['nullable'] ? ' NULL' : ' NOT NULL');
        if ($current['default'] !== null) {
            $definition .= ' DEFAULT ' . $database->quote((string) $current['default']);
        }

        $definition .= ' COMMENT ' . $database->quote((string) $current['comment']);
        $database->execute("ALTER TABLE $name MODIFY {$database->name($column)} $definition");
    }
}
