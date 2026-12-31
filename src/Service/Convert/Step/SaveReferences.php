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
 * Keeps the old row_id of every linked row, so translating can be repeated safely.
 */
class SaveReferences implements ConversionStepInterface
{
    /**
     * Name of the step, as written in the run record.
     */
    public function name(): string
    {
        return 'save references';
    }

    /**
     * Copies the old reference into a temporary column, never overwriting it.
     */
    public function execute(Conversion $conversion): void
    {
        $database = $conversion->database;
        $old = Conversion::OLD;
        foreach ($conversion->links() as $table => $link) {
            $name = $database->name($table);
            if (!isset($database->columns($table)[$old])) {
                $add = "ADD COLUMN $old INT UNSIGNED NULL, ADD KEY migration_batch ($old)";
                $database->execute("ALTER TABLE $name $add");
            }

            $database->execute("UPDATE $name SET $old = {$database->name($link['from'])} WHERE $old IS NULL");
        }
    }
}
