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

/**
 * Drops the keys that would reject new values.
 */
class DropOldKeys implements ConversionStepInterface
{
    /**
     * Name of the step, as written in the run record.
     */
    public function name(): string
    {
        return 'drop old keys';
    }

    /**
     * Drops foreign keys first, then the indexes that use a column about to change.
     */
    public function execute(Conversion $conversion): void
    {
        $database = $conversion->database;
        $recorded = [];
        foreach ($conversion->reference['foreign_keys'] as $key) {
            $recorded[$key['table'] . '.' . $key['name']] = true;
        }

        foreach ($database->foreignKeys() as $key) {
            if (isset($recorded[$key->getTable() . '.' . $key->getName()])) {
                $table = $database->name($key->getTable());
                $database->execute("ALTER TABLE $table DROP FOREIGN KEY " . $database->name($key->getName()));
            }
        }

        foreach ($conversion->links() as $table => $link) {
            $drops = [];
            foreach ($database->indexes($table) as $index) {
                if (array_intersect($index->getColumns(), [...Conversion::STAGING, $link['column']]) === []) {
                    continue;
                }

                $drops[] = $index->getType() === TableKey::PRIMARY
                    ? 'DROP PRIMARY KEY'
                    : 'DROP KEY ' . $database->name($index->getName());
            }

            if ($drops !== []) {
                $database->execute('ALTER TABLE ' . $database->name($table) . ' ' . implode(', ', $drops));
            }
        }

        foreach (array_keys($conversion->entities) as $entity) {
            foreach ($database->indexes($entity) as $index) {
                if ($index->getType() !== TableKey::PRIMARY
                    && array_intersect($index->getColumns(), Conversion::STAGING) !== []) {
                    $database->execute(
                        'ALTER TABLE ' . $database->name($entity) . ' DROP KEY ' . $database->name($index->getName())
                    );
                }
            }
        }
    }
}
