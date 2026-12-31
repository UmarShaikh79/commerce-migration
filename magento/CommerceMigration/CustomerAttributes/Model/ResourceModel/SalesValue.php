<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * The values kept on quotes and orders, in the tables Commerce made for them.
 */
class SalesValue
{
    private const PREFIX = 'magento_customercustomattributes_sales_flat_';

    /** @var \Magento\Framework\App\ResourceConnection */
    private ResourceConnection $resource;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     */
    public function __construct(
        ResourceConnection $resource
    ) {
        $this->resource = $resource;
    }

    /**
     * The attribute columns of a table. Each attribute a store copies to orders has one.
     *
     * @param string $type
     * @return string[]
     */
    public function columns(string $type): array
    {
        $columns = $this->resource->getConnection()->describeTable($this->table($type));

        return array_values(array_diff(array_keys($columns), ['entity_id']));
    }

    /**
     * Write the values of one record.
     *
     * @param string $type
     * @param int $entityId
     * @param array $values
     * @return void
     */
    public function save(string $type, int $entityId, array $values): void
    {
        if ($values === []) {
            return;
        }

        $this->resource->getConnection()->insertOnDuplicate(
            $this->table($type),
            ['entity_id' => $entityId] + $values,
            array_keys($values)
        );
    }

    /**
     * The values of one record.
     *
     * @param string $type
     * @param int $entityId
     * @return array
     */
    public function load(string $type, int $entityId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()->from($this->table($type))->where('entity_id = ?', $entityId);
        $row = $connection->fetchRow($select) ?: [];
        unset($row['entity_id']);

        return array_filter($row, static fn ($value): bool => (string) $value !== '');
    }

    /**
     * Add a column for a new attribute, unless the table has it.
     *
     * @param string $type
     * @param string $column
     * @param array $definition
     * @return void
     */
    public function addColumn(string $type, string $column, array $definition): void
    {
        $connection = $this->resource->getConnection();
        if (!$connection->tableColumnExists($this->table($type), $column)) {
            $connection->addColumn($this->table($type), $column, $definition);
        }
    }

    /**
     * Drop the column of a deleted attribute.
     *
     * @param string $type
     * @param string $column
     * @return void
     */
    public function dropColumn(string $type, string $column): void
    {
        $connection = $this->resource->getConnection();
        if ($connection->tableColumnExists($this->table($type), $column)) {
            $connection->dropColumn($this->table($type), $column);
        }
    }

    /**
     * Table name.
     *
     * @param string $type
     * @return string
     */
    private function table(string $type): string
    {
        return $this->resource->getTableName(self::PREFIX . $type);
    }
}
