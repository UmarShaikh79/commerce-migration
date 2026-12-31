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
use CommerceMigration\Mapper\Convert\TableKeyMapper;

/**
 * The keys of Magento Open Source, read from the db_schema.xml files of an installed target project.
 */
class OpenSourceSchema
{
    private const TYPE_ATTRIBUTE = 'http://www.w3.org/2001/XMLSchema-instance';

    /** @var \CommerceMigration\Mapper\Convert\TableKeyMapper */
    private TableKeyMapper $mapper;

    /**
     * Takes what the class works with.
     */
    public function __construct(TableKeyMapper $mapper)
    {
        $this->mapper = $mapper;
    }

    /**
     * @param string $projectDir
     * @return array<string, TableKey[]> Table => keys.
     * @throws ConvertException
     */
    public function load(string $projectDir): array
    {
        $files = glob(rtrim($projectDir, '/') . '/vendor/magento/module-*/etc/db_schema.xml') ?: [];
        if ($files === []) {
            $message = 'No Magento db_schema.xml under --open-source. Run composer install there first.';
            throw new ConvertException($message);
        }

        return $this->read($files);
    }

    /**
     * The keys the tool's own modules declare. Magento's schema does not have them.
     *
     * @param string $modulesDir Holds Vendor/Module folders.
     * @param string[] $modules Vendor/Module folders.
     * @return array<string, TableKey[]> Table => keys.
     * @throws ConvertException
     */
    public function loadModules(string $modulesDir, array $modules): array
    {
        $files = [];
        foreach ($modules as $module) {
            $file = $modulesDir . '/' . $module . '/etc/db_schema.xml';
            if (is_file($file)) {
                $files[] = $file;
            }
        }

        return $this->read($files);
    }

    /**
     * @param array<string, TableKey[]> $keys
     * @param string $modulesDir
     * @param string[] $modules
     * @return array<string, TableKey[]> The keys without those an added module switches off.
     */
    public function without(array $keys, string $modulesDir, array $modules): array
    {
        foreach ($modules as $module) {
            $file = $modulesDir . '/' . $module . '/etc/db_schema.xml';
            $xml = is_file($file) ? simplexml_load_file($file) : false;
            foreach ($xml === false ? [] : $xml->table as $table) {
                $name = (string) $table['name'];
                foreach ($table->constraint as $constraint) {
                    if ((string) $constraint['disabled'] !== 'true') {
                        continue;
                    }

                    $gone = (string) $constraint['referenceId'];
                    $keys[$name] = array_values(array_filter(
                        $keys[$name] ?? [],
                        static fn (TableKey $key): bool => $key->getType() === TableKey::INDEX
                            || $key->getName() !== $gone
                    ));
                }
            }
        }

        return $keys;
    }

    /**
     * @param string[] $files db_schema.xml files.
     * @return array<string, TableKey[]>
     * @throws ConvertException
     */
    private function read(array $files): array
    {
        $keys = [];
        foreach ($files as $file) {
            $xml = simplexml_load_file($file);
            if ($xml === false) {
                throw new ConvertException('Cannot read ' . $file);
            }

            foreach ($xml->table as $table) {
                $name = (string) $table['name'];
                foreach ($table->constraint as $constraint) {
                    if ((string) $constraint['disabled'] === 'true') {
                        continue;
                    }

                    $keys[$name][(string) $constraint['referenceId']] = $this->constraint($name, $constraint);
                }

                foreach ($table->index as $index) {
                    $keys[$name][(string) $index['referenceId']] = $this->key($name, $index, TableKey::INDEX);
                }
            }
        }

        return array_map('array_values', $keys);
    }

    /**
     * Constraint.
     */
    private function constraint(string $table, \SimpleXMLElement $node): TableKey
    {
        $type = (string) $node->attributes(self::TYPE_ATTRIBUTE)['type'];
        if ($type !== TableKey::FOREIGN) {
            return $this->key($table, $node, $type);
        }

        return $this->mapper->map([
            'table' => $table,
            'name' => (string) $node['referenceId'],
            'type' => $type,
            'columns' => [(string) $node['column']],
            'parent' => (string) $node['referenceTable'],
            'parent_columns' => [(string) $node['referenceColumn']],
            'on_delete' => (string) $node['onDelete'],
        ]);
    }

    /**
     * Key.
     */
    private function key(string $table, \SimpleXMLElement $node, string $type): TableKey
    {
        $columns = [];
        foreach ($node->column as $column) {
            $columns[] = (string) $column['name'];
        }

        return $this->mapper->map([
            'table' => $table,
            'name' => (string) $node['referenceId'],
            'type' => $type,
            'columns' => $columns,
        ]);
    }
}
