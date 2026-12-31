<?php
/**
 * @package CommerceMigration_Reminders
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Reminders\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * Reminder rules and who got them.
 */
class Rules
{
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
     * All the rules.
     *
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()->from($this->table('magento_reminder_rule'))->order('rule_id');

        return $connection->fetchAll($select);
    }

    /**
     * Switched on and inside its dates.
     *
     * @param string $today
     * @return array<int, array<string, mixed>>
     */
    public function running(string $today): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('magento_reminder_rule'))
            ->where('is_active = ?', 1)
            ->where('from_date IS NULL OR from_date <= ?', $today)
            ->where('to_date IS NULL OR to_date >= ?', $today);

        return $connection->fetchAll($select);
    }

    /**
     * Customers of the rule's websites with a cart or a wish list that holds something.
     *
     * @param int $ruleId
     * @param int $after Only customers with a higher number.
     * @param int $limit
     * @return array
     */
    public function candidates(int $ruleId, int $after, int $limit): array
    {
        $connection = $this->resource->getConnection();
        $cart = 'SELECT 1 FROM ' . $this->table('quote')
            . ' q WHERE q.customer_id = c.entity_id AND q.is_active = 1 AND q.items_count > 0';
        $wishlist = 'SELECT 1 FROM ' . $this->table('wishlist') . ' w JOIN ' . $this->table('wishlist_item')
            . ' i ON i.wishlist_id = w.wishlist_id WHERE w.customer_id = c.entity_id';
        $select = $connection->select()
            ->from(
                ['c' => $this->table('customer_entity')],
                ['customer_id' => 'entity_id', 'email', 'firstname', 'lastname', 'store_id', 'website_id']
            )
            ->join(['r' => $this->table('magento_reminder_rule_website')], 'r.website_id = c.website_id', [])
            ->where('r.rule_id = ?', $ruleId)
            ->where('c.is_active = ?', 1)
            ->where('c.entity_id > ?', $after)
            ->where('EXISTS (' . $cart . ') OR EXISTS (' . $wishlist . ')')
            ->order('c.entity_id ASC')
            ->limit($limit);

        return $connection->fetchAll($select);
    }

    /**
     * What each customer left behind.
     *
     * @param int[] $customerIds
     * @return array "cart" and "wishlist" by customer number.
     */
    public function facts(array $customerIds): array
    {
        $connection = $this->resource->getConnection();
        $facts = [];
        $carts = $connection->select()->from($this->table('quote'), [
            'entity_id', 'customer_id', 'subtotal', 'grand_total', 'items_count', 'items_qty', 'is_virtual',
            'coupon_code', 'store_id',
            'days' => new \Zend_Db_Expr('DATEDIFF(UTC_TIMESTAMP(), GREATEST(created_at, updated_at))'),
        ])->where('customer_id IN (?)', $customerIds)->where('is_active = 1')->where('items_count > 0')
            ->order('updated_at ASC');
        foreach ($connection->fetchAll($carts) as $cart) {
            $items = $connection->select()->from($this->table('quote_item'), ['sku', 'store_id'])
                ->where('quote_id = ?', $cart['entity_id']);
            $rows = $connection->fetchAll($items);
            $cart['coupon_code'] = (string) $cart['coupon_code'];
            $cart['skus'] = array_column($rows, 'sku');
            $cart['store_ids'] = array_column($rows, 'store_id');
            $facts[(int) $cart['customer_id']]['cart'] = $cart;
        }

        $lists = $connection->select()
            ->from(['w' => $this->table('wishlist')], [
                'customer_id', 'shared',
                'days' => new \Zend_Db_Expr('DATEDIFF(UTC_TIMESTAMP(), w.updated_at)'),
            ])
            ->join(['i' => $this->table('wishlist_item')], 'i.wishlist_id = w.wishlist_id', ['store_id'])
            ->where('w.customer_id IN (?)', $customerIds);
        foreach ($connection->fetchAll($lists) as $row) {
            $id = (int) $row['customer_id'];
            $list = $facts[$id]['wishlist']
                ?? ['days' => (int) $row['days'], 'items_count' => 0, 'shared' => false, 'store_ids' => []];
            $list['days'] = min($list['days'], (int) $row['days']);
            $list['items_count']++;
            $list['shared'] = $list['shared'] || (int) $row['shared'] > 0;
            $list['store_ids'][] = $row['store_id'];
            $facts[$id]['wishlist'] = $list;
        }

        return $facts;
    }

    /**
     * @param int $ruleId
     * @param int[] $customerIds
     * @return array First and last time each customer was sent this rule.
     */
    public function history(int $ruleId, array $customerIds): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('magento_reminder_rule_log'), [
                'customer_id',
                'first' => new \Zend_Db_Expr('MIN(sent_at)'),
                'last' => new \Zend_Db_Expr('MAX(sent_at)'),
            ])
            ->where('rule_id = ?', $ruleId)
            ->where('customer_id IN (?)', $customerIds)
            ->group('customer_id');

        return array_column($connection->fetchAll($select), null, 'customer_id');
    }

    /**
     * @param int $ruleId
     * @param int $customerId
     * @return array The coupon and failures kept for this customer; empty when there is none.
     */
    public function match(int $ruleId, int $customerId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()->from($this->table('magento_reminder_rule_coupon'))
            ->where('rule_id = ?', $ruleId)->where('customer_id = ?', $customerId);

        return $connection->fetchRow($select) ?: [];
    }

    /**
     * @param int $ruleId
     * @param int $customerId
     * @param int|null $couponId
     * @param int $failed Emails that could not be sent so far.
     * @return void
     */
    public function saveMatch(int $ruleId, int $customerId, ?int $couponId, int $failed): void
    {
        $this->resource->getConnection()->insertOnDuplicate(
            $this->table('magento_reminder_rule_coupon'),
            [
                'rule_id' => $ruleId,
                'customer_id' => $customerId,
                'coupon_id' => $couponId,
                'emails_failed' => $failed,
                'is_active' => 1,
                'associated_at' => gmdate('Y-m-d H:i:s'),
            ],
            ['coupon_id', 'emails_failed', 'is_active']
        );
    }

    /**
     * @return array Active cart price rules that can make a coupon for each customer, by number.
     */
    public function couponRules(): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()->from($this->table('salesrule'), ['rule_id', 'name'])
            ->where('is_active = 1')->where('coupon_type = 3 OR (coupon_type = 2 AND use_auto_generation = 1)')
            ->order('name');

        return $connection->fetchPairs($select);
    }

    /**
     * Text the rules.
     *
     * @param int $ruleId
     * @param int $storeId
     * @return array<string, mixed> Label and description for the store, empty when there is none.
     */
    public function text(int $ruleId, int $storeId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('magento_reminder_template'))
            ->where('rule_id = ?', $ruleId)
            ->where('store_id = ?', $storeId);

        return $connection->fetchRow($select) ?: [];
    }

    /**
     * Log the rules.
     *
     * @param int $ruleId
     * @param int $customerId
     * @return void
     */
    public function log(int $ruleId, int $customerId): void
    {
        $this->resource->getConnection()->insert(
            $this->table('magento_reminder_rule_log'),
            ['rule_id' => $ruleId, 'customer_id' => $customerId, 'sent_at' => gmdate('Y-m-d H:i:s')]
        );
    }

    /**
     * Insert the rules.
     *
     * @param array<string,mixed> $row
     * @param int[] $websiteIds
     * @return void
     */
    public function insert(array $row, array $websiteIds): void
    {
        $connection = $this->resource->getConnection();
        $connection->insert($this->table('magento_reminder_rule'), $row);
        $ruleId = (int) $connection->lastInsertId($this->table('magento_reminder_rule'));
        foreach ($websiteIds as $websiteId) {
            $connection->insert(
                $this->table('magento_reminder_rule_website'),
                ['rule_id' => $ruleId, 'website_id' => $websiteId]
            );
        }
    }

    /**
     * Delete the rules.
     *
     * @param int $ruleId
     * @return void
     */
    public function delete(int $ruleId): void
    {
        $this->resource->getConnection()->delete($this->table('magento_reminder_rule'), ['rule_id = ?' => $ruleId]);
    }

    /**
     * Table the rules.
     *
     * @param string $name
     * @return string
     */
    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }
}
