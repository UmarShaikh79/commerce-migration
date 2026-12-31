<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * Turns an operator and a value of a segment condition into SQL.
 */
class SqlCondition
{
    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     */
    public function __construct(ResourceConnection $resource)
    {
        $this->resource = $resource;
    }

    /**
     * The condition on one column. An unknown operator or an empty list matches nothing.
     *
     * @param string $field
     * @param string $operator
     * @param mixed $value
     * @return string
     */
    public function make(string $field, string $operator, $value): string
    {
        $connection = $this->resource->getConnection();
        $values = is_array($value) ? $value : array_map('trim', explode(',', (string) $value));
        $values = array_values($values);
        $single = count($values) === 1 ? (string) $values[0] : (is_array($value) ? '' : (string) $value);
        if (count($values) > 1) {
            $operator = ['==' => '()', '!=' => '!()'][$operator] ?? $operator;
        }

        $compare = ['==' => '=', '!=' => '<>', '>' => '>', '>=' => '>=', '<' => '<', '<=' => '<='];
        if (isset($compare[$operator])) {
            return $connection->quoteInto("$field {$compare[$operator]} ?", $single);
        }

        if ($values === []) {
            return '1 = 0';
        }

        if ($values === ['']) {
            return '1 = 0';
        }

        if (in_array($operator, ['()', '!()'], true)) {
            $not = $operator === '!()' ? 'NOT ' : '';

            return $connection->quoteInto("$field {$not}IN (?)", $values);
        }

        if (in_array($operator, ['{}', '!{}'], true)) {
            $not = $operator === '!{}' ? 'NOT ' : '';
            $parts = [];
            foreach ($values as $one) {
                $parts[] = $connection->quoteInto("$field {$not}LIKE ?", '%' . $one . '%');
            }

            return '(' . implode(' AND ', $parts) . ')';
        }

        return $this->inList($field, $operator, $values);
    }

    /**
     * Conditions on a column holding a comma separated list.
     *
     * @param string $field
     * @param string $operator
     * @param array $values
     * @return string
     */
    private function inList(string $field, string $operator, array $values): string
    {
        if (!in_array($operator, ['[]', '![]', 'finset', '!finset'], true)) {
            return '1 = 0';
        }

        $connection = $this->resource->getConnection();
        $parts = [];
        foreach ($values as $one) {
            $parts[] = $connection->quoteInto("FIND_IN_SET(?, $field) > 0", (string) $one);
        }

        // "equals" needs every chosen value, "contains" any of them.
        $glue = $operator === 'finset' || $operator === '!finset' ? ' AND ' : ' OR ';
        $sql = '(' . implode($glue, $parts) . ')';

        return str_starts_with($operator, '!') ? 'NOT ' . $sql : $sql;
    }
}
