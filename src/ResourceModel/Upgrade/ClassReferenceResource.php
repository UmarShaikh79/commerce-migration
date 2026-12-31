<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ResourceModel\Upgrade;

use CommerceMigration\Data\Upgrade\ClassReference;
use CommerceMigration\ResourceModel\Convert\ConvertDatabase;

/**
 * Database access for the classes attributes name.
 */
class ClassReferenceResource
{
    private const COLUMNS = [
        'eav_attribute' => ['attribute_model', 'backend_model', 'frontend_model', 'source_model'],
        'catalog_eav_attribute' => ['frontend_input_renderer'],
        'customer_eav_attribute' => ['data_model'],
    ];

    private ConvertDatabase $database;

    public function __construct(ConvertDatabase $database)
    {
        $this->database = $database;
    }

    /**
     * @return ClassReference[]
     */
    public function references(): array
    {
        $references = [];
        foreach (self::COLUMNS as $table => $columns) {
            if (!$this->database->hasTable($table)) {
                continue;
            }

            foreach (array_intersect($columns, array_keys($this->database->columns($table))) as $column) {
                array_push($references, ...$this->read($table, $column));
            }
        }

        return $references;
    }

    /**
     * @param ClassReference $reference
     * @param string|null $replacement Null empties the column.
     * @return void
     */
    public function replace(ClassReference $reference, ?string $replacement): void
    {
        $this->database->execute(sprintf(
            'UPDATE %s SET %s = %s WHERE attribute_id = %d',
            $this->database->name((string) $reference->getTable()),
            $this->database->name((string) $reference->getColumn()),
            $replacement === null ? 'NULL' : $this->database->quote($replacement),
            (int) $reference->getAttributeId()
        ));
    }

    private function read(string $table, string $column): array
    {
        $name = $this->database->name($column);
        $input = $column === 'source_model' ? 'frontend_input' : "''";
        $sql = "SELECT attribute_id, $name AS class_name, $input AS input FROM " . $this->database->name($table)
            . " WHERE $name <> '' ORDER BY attribute_id";
        $references = [];
        foreach ($this->database->rows($sql) as $row) {
            $reference = new ClassReference();
            $reference->setTable($table)->setColumn($column)
                ->setAttributeId((int) $row['attribute_id'])->setClassName((string) $row['class_name']);
            $reference->setInput((string) $row['input']);
            $references[] = $reference;
        }

        return $references;
    }
}
