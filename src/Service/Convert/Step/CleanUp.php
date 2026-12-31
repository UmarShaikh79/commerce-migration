<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Convert\Step;

use CommerceMigration\ResourceModel\Convert\ConvertDatabase;
use CommerceMigration\Service\Convert\Conversion;

/**
 * Removes the staging columns and what only Commerce understands.
 */
class CleanUp implements ConversionStepInterface
{
    private const COMMERCE_CLASSES = 'GiftCard|TargetRule|Rma|GiftWrapping|Staging|Banner|Reward|VisualMerchandiser';

    /**
     * Name of the step, as written in the run record.
     */
    public function name(): string
    {
        return 'clean up';
    }

    /**
     * Drops old columns and clears Commerce class names.
     */
    public function execute(Conversion $conversion): void
    {
        $this->disableRevived($conversion);
        foreach ($conversion->links() as $table => $link) {
            $unwanted = $link['from'] === 'row_id' ? ['row_id', Conversion::OLD] : [Conversion::OLD];
            $this->drop($conversion, $table, $unwanted);
        }

        foreach (array_keys($conversion->entities) as $entity) {
            $this->drop($conversion, $entity, Conversion::STAGING);
        }

        $this->clearClasses($conversion);
    }

    /**
     * Drop.
     */
    private function drop(Conversion $conversion, string $table, array $columns): void
    {
        $database = $conversion->database;
        $drops = [];
        foreach (array_intersect($columns, array_keys($database->columns($table))) as $column) {
            $drops[] = 'DROP COLUMN ' . $database->name($column);
        }

        if ($drops !== []) {
            $database->execute('ALTER TABLE ' . $database->name($table) . ' ' . implode(', ', $drops));
        }
    }

    /**
     * An ended version that stayed is switched off, so the storefront does not change.
     */
    private function disableRevived(Conversion $conversion): void
    {
        $database = $conversion->database;
        foreach ($conversion->switches() as $entity => $switch) {
            $ids = $conversion->revived($entity);
            if ($ids === []) {
                continue;
            }

            $database->execute(sprintf(
                'UPDATE %s SET value = %d WHERE attribute_id = %d AND %s IN (%s)',
                $database->name($switch['table']),
                $switch['off'],
                $switch['attribute'],
                $database->name($conversion->entities[$entity]['id']),
                implode(',', $ids)
            ));
        }

        foreach ($conversion->entities as $entity => $definition) {
            $ids = $conversion->revived($entity);
            $columns = $ids === [] ? [] : $database->columns($entity);
            if (!isset($columns['is_active'])) {
                continue;
            }

            $database->execute(sprintf(
                'UPDATE %s SET is_active = 0%s WHERE %s IN (%s)',
                $database->name($entity),
                $this->timesKept($database, $columns),
                $database->name($definition['id']),
                implode(',', $ids)
            ));
        }
    }

    /**
     * A column that stamps itself on every update is set to itself, so the row keeps its time.
     */
    private function timesKept(ConvertDatabase $database, array $columns): string
    {
        $kept = '';
        foreach ($columns as $name => $column) {
            if (stripos((string) $column['extra'], 'on update') !== false) {
                $kept .= ', ' . $database->name($name) . ' = ' . $database->name($name);
            }
        }

        return $kept;
    }

    /**
     * Clear classes.
     */
    private function clearClasses(Conversion $conversion): void
    {
        $database = $conversion->database;
        if (!$database->hasTable('eav_attribute')) {
            return;
        }

        $pattern = $database->quote('^Magento.(' . self::COMMERCE_CLASSES . ').');
        foreach (['backend_model', 'source_model', 'frontend_model'] as $column) {
            $where = "$column REGEXP $pattern";
            $sql = "SELECT attribute_id, attribute_code, $column FROM eav_attribute WHERE $where";
            foreach ($database->rows($sql) as $row) {
                $line = implode("\t", $row) . "\n";
                file_put_contents($conversion->runDir . '/cleared-classes.tsv', $line, FILE_APPEND);
            }

            $value = $column === 'source_model' ? $this->standardSource($database) : 'NULL';
            $database->execute("UPDATE eav_attribute SET $column = $value WHERE $where");
        }
    }

    /**
     * A list attribute with no source crashes outside the catalogue, so it gets Magento's standard one.
     */
    private function standardSource(ConvertDatabase $database): string
    {
        $source = 'Magento\\Eav\\Model\\Entity\\Attribute\\Source\\';

        return "CASE WHEN frontend_input IN ('select', 'multiselect') THEN " . $database->quote($source . 'Table')
            . " WHEN frontend_input = 'boolean' THEN " . $database->quote($source . 'Boolean') . ' ELSE NULL END';
    }
}
