<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Service;

use CommerceMigration\CustomerAttributes\Model\AttributeTypes;
use CommerceMigration\CustomerAttributes\Model\ResourceModel\SalesValue;
use Magento\Framework\DB\Ddl\Table;

/**
 * Each attribute has a column on the tables that keep the values of quotes and orders.
 */
class SalesColumns
{
    private const DEFINITIONS = [
        'datetime' => ['type' => Table::TYPE_DATE],
        'decimal' => ['type' => Table::TYPE_DECIMAL, 'length' => '12,4'],
        'int' => ['type' => Table::TYPE_INTEGER],
        'text' => ['type' => Table::TYPE_TEXT],
        'varchar' => ['type' => Table::TYPE_TEXT, 'length' => 255],
    ];

    /** @var SalesValue */
    private SalesValue $values;

    /**
     * Constructor.
     *
     * @param SalesValue $values
     */
    public function __construct(SalesValue $values)
    {
        $this->values = $values;
    }

    /**
     * Add the columns of an attribute.
     *
     * @param string $entity
     * @param string $code
     * @param string $backendType
     * @return void
     */
    public function add(string $entity, string $code, string $backendType): void
    {
        if (!isset(self::DEFINITIONS[$backendType])) {
            return;
        }

        foreach ($this->columns($entity, $code) as $type => $column) {
            $definition = self::DEFINITIONS[$backendType];
            $definition['comment'] = ucwords(str_replace('_', ' ', $column));
            $this->values->addColumn($type, $column, $definition);
        }
    }

    /**
     * Drop the columns of an attribute.
     *
     * @param string $entity
     * @param string $code
     * @return void
     */
    public function remove(string $entity, string $code): void
    {
        foreach ($this->columns($entity, $code) as $type => $column) {
            $this->values->dropColumn($type, $column);
        }
    }

    /**
     * Column name by table.
     *
     * @param string $entity
     * @param string $code
     * @return array<string, string>
     */
    private function columns(string $entity, string $code): array
    {
        if ($entity === AttributeTypes::ADDRESS) {
            return ['order_address' => $code, 'quote_address' => $code];
        }

        return ['order' => 'customer_' . $code, 'quote' => 'customer_' . $code];
    }
}
