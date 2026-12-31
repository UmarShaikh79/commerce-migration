<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Model\ResourceModel;

use CommerceMigration\CustomerSegments\Data\Subject;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\EntityManager\MetadataPool;

/**
 * Asks the database whether a customer or visitor has something a condition describes.
 */
class Facts
{
    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /** @var SqlCondition */
    private SqlCondition $sql;

    /** @var MetadataPool */
    private MetadataPool $metadata;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     * @param SqlCondition $sql
     * @param MetadataPool $metadata
     */
    public function __construct(ResourceConnection $resource, SqlCondition $sql, MetadataPool $metadata)
    {
        $this->resource = $resource;
        $this->sql = $sql;
        $this->metadata = $metadata;
    }

    /**
     * The SQL of an operator and value.
     *
     * @param string $field
     * @param string $operator
     * @param mixed $value
     * @return string
     */
    public function condition(string $field, string $operator, $value): string
    {
        return $this->sql->make($field, $operator, $value);
    }

    /**
     * Does the customer's own value of an attribute meet the condition.
     *
     * @param Subject $subject
     * @param string $table
     * @param int|null $attributeId Null for a column of the customer table.
     * @param string $where
     * @return bool
     */
    public function customerHas(Subject $subject, string $table, ?int $attributeId, string $where): bool
    {
        $select = $this->select()
            ->from(['main' => $this->table($table)], [new \Zend_Db_Expr('1')])
            ->join(['customer' => $this->table('customer_entity')], 'customer.entity_id = main.entity_id', [])
            ->where('main.entity_id = ?', $subject->getCustomerId())
            ->where('customer.website_id = ?', $subject->getWebsiteId())
            ->where($where);
        if ($attributeId !== null) {
            $select->where('main.attribute_id = ?', $attributeId);
        }

        return $this->exists($select);
    }

    /**
     * Is the customer subscribed to the newsletter in this website.
     *
     * @param Subject $subject
     * @return bool
     */
    public function isSubscribed(Subject $subject): bool
    {
        return $this->exists($this->select()
            ->from($this->table('newsletter_subscriber'), [new \Zend_Db_Expr('1')])
            ->where('customer_id = ?', $subject->getCustomerId())
            ->where('subscriber_status = ?', 1)
            ->where('store_id IN (?)', $subject->getStoreIds()));
    }

    /**
     * Does the store credit of this website meet the condition.
     *
     * @param Subject $subject
     * @param string $operator
     * @param string $value
     * @return bool
     */
    public function hasCredit(Subject $subject, string $operator, string $value): bool
    {
        $table = $this->table('magento_customerbalance');
        if (!$this->resource->getConnection()->isTableExists($table)) {
            return false;
        }

        return $this->exists($this->select()
            ->from($table, [new \Zend_Db_Expr('1')])
            ->where('customer_id = ?', $subject->getCustomerId())
            ->where('website_id = ?', $subject->getWebsiteId())
            ->where($this->condition('amount', $operator, $value)));
    }

    /**
     * Is there an address of the customer that meets the filters.
     *
     * @param Subject $subject
     * @param string $where Filters on the address as "address".
     * @return bool
     */
    public function hasAddress(Subject $subject, string $where): bool
    {
        $select = $this->select()
            ->from(['address' => $this->table('customer_address_entity')], [new \Zend_Db_Expr('1')])
            ->join(['customer' => $this->table('customer_entity')], 'customer.entity_id = address.parent_id', [])
            ->where('address.parent_id = ?', $subject->getCustomerId())
            ->where('customer.store_id IN (?)', $subject->getStoreIds());
        if ($where !== '') {
            $select->where($where);
        }

        return $this->exists($select);
    }

    /**
     * Filter on an address attribute that is not a column of the address table.
     *
     * @param string $table
     * @param int $attributeId
     * @param string $operator
     * @param mixed $value
     * @return string
     */
    public function addressValueFilter(string $table, int $attributeId, string $operator, $value): string
    {
        $select = $this->select()
            ->from(['val' => $this->table($table)], [new \Zend_Db_Expr('1')])
            ->where('val.attribute_id = ?', $attributeId)
            ->where('val.entity_id = address.entity_id')
            ->where($this->condition('val.value', $operator, $value));

        return 'EXISTS (' . $select->assemble() . ')';
    }

    /**
     * Filter: the address is the default one of a kind.
     *
     * @param string $column default_billing or default_shipping.
     * @return string
     */
    public function defaultAddressFilter(string $column): string
    {
        $select = $this->select()
            ->from(['owner' => $this->table('customer_entity')], [new \Zend_Db_Expr('1')])
            ->where(($column === 'default_shipping' ? 'owner.default_shipping' : 'owner.default_billing')
                . ' = address.entity_id');

        return 'EXISTS (' . $select->assemble() . ')';
    }

    /**
     * A total of the active cart of the visitor or customer meets the condition.
     *
     * @param Subject $subject
     * @param string $column Column of the cart, or of its addresses when summed.
     * @param bool $summed
     * @param string $operator
     * @param string $value
     * @return bool
     */
    public function cartHas(Subject $subject, string $column, bool $summed, string $operator, string $value): bool
    {
        $select = $this->cartSelect($subject)->columns([new \Zend_Db_Expr('1')]);
        $field = $this->totalField($select, $column, $summed);
        if ($field === null) {
            return false;
        }

        return $this->exists($select->where($this->condition($field, $operator, $value)));
    }

    /**
     * Is there a cart item meeting the filters.
     *
     * @param Subject $subject
     * @param string $where Filters on the item as "item".
     * @return bool
     */
    public function hasCartItem(Subject $subject, string $where): bool
    {
        $select = $this->cartSelect($subject)
            ->join(['item' => $this->table('quote_item')], 'item.quote_id = quote.entity_id', [])
            ->columns([new \Zend_Db_Expr('1')]);
        if ($where !== '') {
            $select->where($where);
        }

        return $this->exists($select);
    }

    /**
     * Is there a wish list item meeting the filters.
     *
     * @param Subject $subject
     * @param string $where
     * @return bool
     */
    public function hasWishlistItem(Subject $subject, string $where): bool
    {
        if (!$subject->getCustomerId()) {
            return false;
        }

        $select = $this->select()
            ->from(['item' => $this->table('wishlist_item')], [new \Zend_Db_Expr('1')])
            ->join(['list' => $this->table('wishlist')], 'list.wishlist_id = item.wishlist_id', [])
            ->where('list.customer_id = ?', $subject->getCustomerId())
            ->where('item.store_id IN (?)', $subject->getStoreIds());
        if ($where !== '') {
            $select->where($where);
        }

        return $this->exists($select);
    }

    /**
     * Is there a viewed product meeting the filters.
     *
     * @param Subject $subject
     * @param string $where
     * @return bool
     */
    public function hasViewed(Subject $subject, string $where): bool
    {
        if (!$subject->getCustomerId()) {
            if (!$subject->getVisitorId()) {
                return false;
            }
        }

        $select = $this->select()
            ->from(['item' => $this->table('report_viewed_product_index')], [new \Zend_Db_Expr('1')])
            ->where('item.store_id IN (?)', $subject->getStoreIds());
        $subject->getCustomerId()
            ? $select->where('item.customer_id = ?', $subject->getCustomerId())
            : $select->where('item.visitor_id = ?', $subject->getVisitorId());
        if ($where !== '') {
            $select->where($where);
        }

        return $this->exists($select);
    }

    /**
     * Is there an ordered item meeting the filters.
     *
     * @param Subject $subject
     * @param string $where
     * @return bool
     */
    public function hasOrdered(Subject $subject, string $where): bool
    {
        if (!$subject->getCustomerId()) {
            return false;
        }

        $select = $this->select()
            ->from(['item' => $this->table('sales_order_item')], [new \Zend_Db_Expr('1')])
            ->join(['sales_order' => $this->table('sales_order')], 'sales_order.entity_id = item.order_id', [])
            ->where('sales_order.customer_id = ?', $subject->getCustomerId())
            ->where('sales_order.store_id IN (?)', $subject->getStoreIds());
        if ($where !== '') {
            $select->where($where);
        }

        return $this->exists($select);
    }

    /**
     * Does a figure over the customer's orders meet the condition.
     *
     * @param Subject $subject
     * @param string $figure One of the figures of orderFigure.
     * @param string $operator
     * @param string $value
     * @param string $where Filters on the order as "sales_order".
     * @return bool
     */
    public function ordersMeet(Subject $subject, string $figure, string $operator, string $value, string $where): bool
    {
        $figures = [
            'count' => 'COUNT(*)',
            'amount_total' => 'COALESCE(SUM(sales_order.base_grand_total), 0)',
            'amount_average' => 'COALESCE(AVG(sales_order.base_grand_total), 0)',
            'quantity_total' => 'SUM(sales_order.total_qty_ordered)',
            'quantity_average' => 'AVG(sales_order.total_qty_ordered)',
        ];
        $compare = ['==' => '=', '!=' => '<>', '>' => '>', '>=' => '>=', '<' => '<', '<=' => '<='];
        if (!$subject->getCustomerId()) {
            return false;
        }

        if (!isset($figures[$figure], $compare[$operator])) {
            return false;
        }

        $test = $figures[$figure] . ' ' . $compare[$operator] . ' ' . (float) $value;
        $select = $this->select()
            ->from(['sales_order' => $this->table('sales_order')], [new \Zend_Db_Expr("IF($test, 1, 0)")])
            ->where('sales_order.customer_id = ?', $subject->getCustomerId())
            ->where('sales_order.store_id IN (?)', $subject->getStoreIds());
        if ($where !== '') {
            $select->where($where);
        }

        return $this->exists($select);
    }

    /**
     * Is there an order address meeting the filters.
     *
     * @param Subject $subject
     * @param string $where Filters on the address as "order_address".
     * @return bool
     */
    public function hasOrderAddress(Subject $subject, string $where): bool
    {
        if (!$subject->getCustomerId()) {
            return false;
        }

        $select = $this->select()
            ->from(['sales_order' => $this->table('sales_order')], [new \Zend_Db_Expr('1')])
            ->join(
                ['order_address' => $this->table('sales_order_address')],
                'order_address.parent_id = sales_order.entity_id',
                []
            )
            ->where('sales_order.customer_id = ?', $subject->getCustomerId());
        if ($where !== '') {
            $select->where($where);
        }

        return $this->exists($select);
    }

    /**
     * Ids of the products whose attribute meets the condition, in a website.
     *
     * @param int $websiteId
     * @param string $code
     * @param string $table
     * @param int|null $attributeId Null for a column of the product table.
     * @param string $operator
     * @param mixed $value
     * @return int[]
     */
    public function productIds(
        int $websiteId,
        string $code,
        string $table,
        ?int $attributeId,
        string $operator,
        $value
    ): array {
        if ($code === 'category_ids') {
            $select = $this->select()
                ->from($this->table('catalog_category_product'), 'product_id')
                ->where($this->condition('category_id', $operator, $value));

            return array_map('intval', $this->resource->getConnection()->fetchCol($select));
        }

        $select = $this->select()->from(['main' => $this->table('catalog_product_entity')], ['entity_id']);
        if ($attributeId === null) {
            $select->where($this->condition('main.' . $code, $operator, $value));

            return array_map('intval', $this->resource->getConnection()->fetchCol($select));
        }

        // The column that ties values to products differs between installations.
        $link = $this->metadata->getMetadata(\Magento\Catalog\Api\Data\ProductInterface::class)->getLinkField();
        $select->join(['val' => $this->table($table)], "val.$link = main.$link", [])
            ->join(['store' => $this->table('store')], 'store.store_id = val.store_id', [])
            ->where('val.attribute_id = ?', $attributeId)
            ->where('store.website_id IN (?)', [0, $websiteId])
            ->where($this->condition('val.value', $operator, $value));

        return array_map('intval', $this->resource->getConnection()->fetchCol($select));
    }

    /**
     * A new query.
     *
     * @return \Magento\Framework\DB\Select
     */
    private function select()
    {
        return $this->resource->getConnection()->select();
    }

    /**
     * Active carts of the visitor or customer in the website.
     *
     * @param Subject $subject
     * @return \Magento\Framework\DB\Select
     */
    private function cartSelect(Subject $subject)
    {
        $connection = $this->resource->getConnection();
        $owner = [$connection->quoteInto('quote.entity_id = ?', $subject->getQuoteId())];
        if ($subject->getCustomerId()) {
            $owner[] = $connection->quoteInto('quote.customer_id = ?', $subject->getCustomerId());
        }

        return $this->select()
            ->from(['quote' => $this->table('quote')], [])
            ->where('quote.is_active = ?', 1)
            ->where('quote.store_id IN (?)', $subject->getStoreIds())
            ->where(implode(' OR ', $owner));
    }

    /**
     * Has the query any row whose first column is true.
     *
     * @param \Magento\Framework\DB\Select $select
     * @return bool
     */
    private function exists($select): bool
    {
        return (int) $this->resource->getConnection()->fetchOne($select->limit(1)) > 0;
    }

    /**
     * Full table name.
     *
     * @param string $name
     * @return string
     */
    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }

    /**
     * The column a cart total is read from, joining the addresses when summed.
     *
     * @param \Magento\Framework\DB\Select $select
     * @param string $column
     * @param bool $summed
     * @return string|null Null when the store has no such column.
     */
    private function totalField(\Magento\Framework\DB\Select $select, string $column, bool $summed): ?string
    {
        $table = $this->table($summed ? 'quote_address' : 'quote');
        if (!$this->resource->getConnection()->tableColumnExists($table, $column)) {
            return null;
        }

        if (!$summed) {
            return 'quote.' . $column;
        }

        $sum = $this->select()
            ->from($table, ['quote_id', 'total' => new \Zend_Db_Expr("SUM($column)")])
            ->group('quote_id');
        $select->join(['total' => $sum], 'total.quote_id = quote.entity_id', []);

        return 'total.total';
    }
}
