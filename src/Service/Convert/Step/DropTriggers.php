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
 * Records and drops every trigger, so nothing else writes. The indexers create them again.
 */
class DropTriggers implements ConversionStepInterface
{
    /**
     * Name of the step, as written in the run record.
     */
    public function name(): string
    {
        return 'triggers';
    }

    /**
     * Saves each trigger to triggers.sql, then drops it.
     */
    public function execute(Conversion $conversion): void
    {
        $database = $conversion->database;
        $sql = 'SELECT trigger_name AS t FROM information_schema.triggers WHERE trigger_schema = DATABASE()';
        $triggers = array_column($database->rows($sql)->fetchAll(), 't');
        foreach ($triggers as $trigger) {
            $row = $database->rows('SHOW CREATE TRIGGER ' . $database->name($trigger))->fetch();
            $statement = $row['SQL Original Statement'] . ";;\n";
            file_put_contents($conversion->runDir . '/triggers.sql', $statement, FILE_APPEND);
            $database->execute('DROP TRIGGER ' . $database->name($trigger));
        }
    }
}
