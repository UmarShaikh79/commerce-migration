<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Convert\Step;

use CommerceMigration\Service\Convert\Conversion;
use CommerceMigration\Exception\ConvertException;

/**
 * Hands numbering to auto increment and drops the six entity sequences.
 */
class ReplaceSequences implements ConversionStepInterface
{
    /**
     * Name of the step, as written in the run record.
     */
    public function name(): string
    {
        return 'sequences';
    }

    /**
     * Sets auto increment past every used number, then drops the sequence.
     */
    public function execute(Conversion $conversion): void
    {
        $database = $conversion->database;
        foreach ($conversion->entities as $entity => $definition) {
            $sequence = $definition['sequence'];
            if (!$database->hasTable($sequence)) {
                continue;
            }

            $next = max(
                (int) $database->value(
                    'SELECT auto_increment FROM information_schema.tables WHERE table_schema = DATABASE()'
                    . ' AND table_name = ' . $database->quote($sequence)
                ),
                1 + (int) $database->value(
                    "SELECT MAX({$database->name($definition['id'])}) FROM {$database->name($entity)}"
                )
            );
            $database->execute('ALTER TABLE ' . $database->name($entity) . ' AUTO_INCREMENT = ' . $next);
            foreach ($database->foreignKeys() as $key) {
                if ($key->getParent() === $sequence) {
                    throw new ConvertException($key->getTable() . ' still points at ' . $sequence);
                }
            }

            $database->execute('DROP TABLE ' . $database->name($sequence));
        }
    }
}
