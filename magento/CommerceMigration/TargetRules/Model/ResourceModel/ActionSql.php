<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Model\ResourceModel;

use CommerceMigration\TargetRules\Model\Action\Attributes;
use CommerceMigration\TargetRules\Model\Action\Combine;
use CommerceMigration\TargetRules\Model\Action\Price;
use Magento\Catalog\Model\Product;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Store\Model\Store;

/**
 * Turns the "products to display" tree of a rule into a condition on a product collection.
 */
class ActionSql
{
    private const COMPARISONS = ['!=', '>=', '<=', '>', '<'];
    private const LISTS = ['{}', '!{}', '()', '!()'];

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
     * The condition of a group, or null when it limits nothing.
     *
     * @param Combine $group
     * @param Product $source The product being shown
     * @param string $sourceCategories Categories named in the rule's own conditions
     * @param int $storeId
     * @return string|null
     */
    public function group(Combine $group, Product $source, string $sourceCategories, int $storeId): ?string
    {
        $not = $group->getValue() ? '' : 'NOT ';
        $parts = [];
        foreach ((array) $group->getConditions() as $condition) {
            $part = $this->part($condition, $source, $sourceCategories, $storeId);
            if ($part !== null) {
                $parts[] = $not . $part;
            }
        }

        if ($parts === []) {
            return null;
        }

        return '(' . implode($group->getAggregator() === 'all' ? ' AND ' : ' OR ', $parts) . ')';
    }

    /**
     * The condition of one entry of a group.
     *
     * @param mixed $condition
     * @param Product $source
     * @param string $sourceCategories
     * @param int $storeId
     * @return string|null
     */
    private function part($condition, Product $source, string $sourceCategories, int $storeId): ?string
    {
        if ($condition instanceof Combine) {
            return $this->group($condition, $source, $sourceCategories, $storeId);
        }

        if ($condition instanceof Price) {
            return $this->price($condition, $source);
        }

        if ($condition->getAttribute() === 'category_ids') {
            return $this->categories($condition, $sourceCategories);
        }

        return $this->attribute($condition, $source, $storeId);
    }

    /**
     * Price against a percentage of the shown product's price.
     *
     * @param Price $condition
     * @param Product $source
     * @return string
     */
    private function price(Price $condition, Product $source): string
    {
        $operator = in_array($condition->getOperator(), self::COMPARISONS, true) ? $condition->getOperator() : '=';
        $limit = round((float) $source->getFinalPrice() * ((float) $condition->getValue() / 100), 4);

        return '(' . $this->connection()->quoteInto('price_index.min_price' . $operator . '?', $limit) . ')';
    }

    /**
     * A test on the categories of the offered product.
     *
     * "The same as" and "a child of" the matched categories compare with the categories named in the rule's
     * conditions, not with those of the product shown: that is what the replaced module does.
     *
     * @param Attributes $condition
     * @param string $sourceCategories
     * @return string
     */
    private function categories(Attributes $condition, string $sourceCategories): string
    {
        $operator = (string) $condition->getOperator();
        $negated = in_array($operator, ['!=', '!{}', '!()'], true);
        $type = $condition->getValueType();
        $connection = $this->connection();
        $select = $connection->select()
            ->from($this->table('catalog_category_product'), 'COUNT(*)')
            ->where('product_id=e.entity_id');

        if ($type === Attributes::CHILD_OF) {
            $select->where('category_id IN(?)', $this->children($this->ids($sourceCategories), $operator));

            return '((' . $select->assemble() . ') > 0)';
        }

        $ids = $this->ids($type === Attributes::SAME_AS ? $sourceCategories : $condition->getValue());
        if ($type === Attributes::SAME_AS) {
            $list = $connection->quote(implode(',', $ids));
            $test = 'FIND_IN_SET(category_id, ' . $list . ')';
            $select->where($negated || $operator === '()' ? $test : 'category_id=' . $list);

            return '((' . $select->assemble() . ')' . ($negated ? ' = 0)' : ' > 0)');
        }

        $select->where('category_id IN(?)', $ids ?: [0]);

        return '((' . $select->assemble() . ')' . ($negated ? ' = 0)' : ' > 0)');
    }

    /**
     * Categories below the given ones.
     *
     * @param int[] $parents
     * @param string $operator
     * @return Select
     */
    private function children(array $parents, string $operator): Select
    {
        $connection = $this->connection();
        $like = $connection->getConcatSql(['tp.path', "'/%'"]);
        $not = $operator === '!()' ? 'NOT ' : '';

        return $connection->select()
            ->from(['tc' => $this->table('catalog_category_entity')], 'entity_id')
            ->join(['tp' => $this->table('catalog_category_entity')], 'tc.path ' . $not . 'LIKE ' . $like, [])
            ->where('tp.entity_id IN(?)', $parents ?: [0]);
    }

    /**
     * A test on a product attribute; null when the attribute is gone.
     *
     * @param Attributes $condition
     * @param Product $source
     * @param int $storeId
     * @return string|null
     */
    private function attribute(Attributes $condition, Product $source, int $storeId): ?string
    {
        $attribute = $condition->getAttributeObject();
        if (!$attribute) {
            return null;
        }

        if (!$attribute->getAttributeId()) {
            return null;
        }

        $code = (string) $condition->getAttribute();
        if ($attribute->isStatic()) {
            return '(' . $this->compare($condition, $source, 'e.' . $code, false) . ')';
        }

        $connection = $this->connection();
        $table = $attribute->getBackendTable();
        $multiple = $attribute->getFrontendInput() === 'multiselect';
        $own = $connection->select()
            ->from(['d' => $table], new \Zend_Db_Expr('1'))
            ->where('d.entity_id = e.entity_id')
            ->where('d.attribute_id = ?', (int) $attribute->getId())
            ->where('d.store_id = ?', Store::DEFAULT_STORE_ID);

        if ($attribute->isScopeGlobal()) {
            $own->where($this->compare($condition, $source, 'd.value', $multiple));
            $children = $connection->select()
                ->from(['c' => $table], new \Zend_Db_Expr('1'))
                ->join(
                    ['relation' => $this->table('catalog_product_relation')],
                    'relation.child_id = c.entity_id',
                    []
                )
                ->where('relation.parent_id = e.entity_id')
                ->where('c.attribute_id = ?', (int) $attribute->getId())
                ->where('c.store_id = ?', Store::DEFAULT_STORE_ID)
                ->where($this->compare($condition, $source, 'c.value', $multiple));

            return 'EXISTS (' . $connection->select()->union([$children, $own], Select::SQL_UNION) . ')';
        }

        $own->joinLeft(
            ['s' => $table],
            's.entity_id = d.entity_id AND s.attribute_id = d.attribute_id AND s.store_id = ' . $storeId,
            []
        );
        $own->where($this->compare($condition, $source, 'IF(s.value_id > 0, s.value, d.value)', $multiple));

        return 'EXISTS (' . $own . ')';
    }

    /**
     * One comparison, with the fixed value of the condition or the value of the product shown.
     *
     * @param Attributes $condition
     * @param Product $source
     * @param string $field
     * @param bool $multiple
     * @return string
     */
    private function compare(Attributes $condition, Product $source, string $field, bool $multiple): string
    {
        $operator = (string) $condition->getOperator();
        if ($condition->getValueType() !== Attributes::CONSTANT) {
            return $this->compareWithSource($source, (string) $condition->getAttribute(), $operator, $field, $multiple);
        }

        $value = $condition->getValueParsed();
        $connection = $this->connection();
        $negated = str_starts_with($operator, '!');
        if ($multiple) {
            if (in_array($operator, self::LISTS, true)) {
                $any = [];
                foreach ((array) $value as $one) {
                    $any[] = $connection->quoteInto('FIND_IN_SET(?, ' . $field . ')', $one);
                }

                return ($negated ? 'NOT ' : '') . '(' . implode(' OR ', $any ?: ['0']) . ')';
            }
        }

        if (in_array($operator, self::COMPARISONS, true)) {
            return $connection->quoteInto($field . $operator . '?', $value);
        }

        if (in_array($operator, ['{}', '!{}'], true)) {
            $not = $negated ? ' NOT' : '';

            return is_array($value)
                ? $connection->quoteInto($field . $not . ' IN (?)', $value)
                : $connection->quoteInto($field . $not . ' LIKE ?', '%' . $value . '%');
        }

        if (in_array($operator, ['()', '!()'], true)) {
            $list = is_array($value) ? $value : preg_split('/\s*,\s*/', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY);

            return $connection->quoteInto($field . ($negated ? ' NOT IN(?)' : ' IN(?)'), $list ?: ['']);
        }

        return $connection->quoteInto($field . '=?', $value);
    }

    /**
     * One comparison with the value that the shown product has.
     *
     * @param Product $source
     * @param string $code
     * @param string $operator
     * @param string $field
     * @param bool $multiple
     * @return string
     */
    private function compareWithSource(
        Product $source,
        string $code,
        string $operator,
        string $field,
        bool $multiple
    ): string {
        $value = $source->getDataUsingMethod($code);
        $value = is_array($value) ? implode(',', $value) : $value;
        if (in_array($value, [null, false], true)) {
            return '0';
        }

        $connection = $this->connection();
        $value = (string) $value;
        if ($multiple) {
            if (in_array($operator, self::LISTS, true)) {
                // As the replaced module does it, "contains" puts its wildcards inside the pattern.
                $value = str_ends_with($operator, '{}') ? '%' . $value . '%' : $value;
                $pattern = $connection->quote(',(' . str_replace(',', '|', $value) . '),');
                $test = "CONCAT(',', " . $field . ", ',') REGEXP " . $pattern;

                return str_starts_with($operator, '!') ? 'NOT (' . $test . ')' : $test;
            }
        }

        if (in_array($operator, self::COMPARISONS, true)) {
            return $connection->quoteInto($field . $operator . '?', $value);
        }

        if (in_array($operator, ['{}', '!{}'], true)) {
            $not = $operator === '!{}' ? ' NOT' : '';

            return $connection->quoteInto($field . $not . ' LIKE ?', '%' . $value . '%');
        }

        if (in_array($operator, ['()', '!()'], true)) {
            $test = 'FIND_IN_SET(' . $field . ', ' . $connection->quote($value) . ')';

            return $operator === '!()' ? 'NOT (' . $test . ')' : $test;
        }

        return $connection->quoteInto($field . '=?', $value);
    }

    /**
     * The numbers in a list of ids.
     *
     * @param mixed $value
     * @return int[]
     */
    private function ids($value): array
    {
        $list = is_array($value) ? $value : explode(',', (string) $value);

        return array_map('intval', array_values(array_filter(array_map('trim', $list), 'is_numeric')));
    }

    /**
     * The connection.
     *
     * @return AdapterInterface
     */
    private function connection(): AdapterInterface
    {
        return $this->resource->getConnection();
    }

    /**
     * A table name.
     *
     * @param string $name
     * @return string
     */
    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }
}
