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
 * Which segments exist and which customers are in them.
 */
class Membership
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
     * Active segments of a website.
     *
     * @param int $websiteId
     * @param string|null $event Only those that listen to this event.
     * @return array
     */
    public function active(int $websiteId, ?string $event = null): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(['s' => $this->table('magento_customersegment_segment')])
            ->join(['w' => $this->table('magento_customersegment_website')], 'w.segment_id = s.segment_id', [])
            ->where('s.is_active = ?', 1)
            ->where('w.website_id = ?', $websiteId);
        if ($event !== null) {
            $listening = $connection->select()
                ->from($this->table('magento_customersegment_event'), 'segment_id')
                ->where('event = ?', $event);
            $select->where('s.segment_id IN (?)', new \Zend_Db_Expr($listening->assemble()));
        }

        return $connection->fetchAll($select);
    }

    /**
     * Segments a customer is recorded in.
     *
     * @param int $customerId
     * @param int $websiteId
     * @return int[]
     */
    public function of(int $customerId, int $websiteId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(['c' => $this->table('magento_customersegment_customer')], 'segment_id')
            ->join(['s' => $this->table('magento_customersegment_segment')], 's.segment_id = c.segment_id', [])
            ->where('s.is_active = ?', 1)
            ->where('c.customer_id = ?', $customerId)
            ->where('c.website_id = ?', $websiteId);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Put a customer into a segment, or keep them there.
     *
     * @param int $segmentId
     * @param int $customerId
     * @param int $websiteId
     * @return void
     */
    public function add(int $segmentId, int $customerId, int $websiteId): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->resource->getConnection()->insertOnDuplicate(
            $this->table('magento_customersegment_customer'),
            [
                'segment_id' => $segmentId,
                'customer_id' => $customerId,
                'website_id' => $websiteId,
                'added_date' => $now,
                'updated_date' => $now,
            ],
            ['updated_date']
        );
    }

    /**
     * Take a customer out of a segment.
     *
     * @param int $segmentId
     * @param int $customerId
     * @param int $websiteId
     * @return void
     */
    public function remove(int $segmentId, int $customerId, int $websiteId): void
    {
        $this->resource->getConnection()->delete($this->table('magento_customersegment_customer'), [
            'segment_id = ?' => $segmentId,
            'customer_id = ?' => $customerId,
            'website_id = ?' => $websiteId,
        ]);
    }

    /**
     * Empty a segment.
     *
     * @param int $segmentId
     * @return void
     */
    public function clear(int $segmentId): void
    {
        $where = ['segment_id = ?' => $segmentId];
        $this->resource->getConnection()->delete($this->table('magento_customersegment_customer'), $where);
    }

    /**
     * Drop the rows of websites a segment no longer belongs to.
     *
     * @param int $segmentId
     * @param int[] $websiteIds
     * @return void
     */
    public function keepWebsites(int $segmentId, array $websiteIds): void
    {
        $where = ['segment_id = ?' => $segmentId];
        if ($websiteIds) {
            $where['website_id NOT IN (?)'] = $websiteIds;
        }

        $this->resource->getConnection()->delete($this->table('magento_customersegment_customer'), $where);
    }

    /**
     * Customers of a website, a page at a time.
     *
     * @param int $websiteId Null for every website, when accounts are shared.
     * @param int $afterId
     * @return int[]
     */
    public function customerIds(?int $websiteId, int $afterId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('customer_entity'), 'entity_id')
            ->where('entity_id > ?', $afterId)
            ->order('entity_id')
            ->limit(500);
        if ($websiteId !== null) {
            $select->where('website_id = ?', $websiteId);
        }

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Website a customer belongs to.
     *
     * @param int $customerId
     * @return int
     */
    public function websiteOf(int $customerId): int
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('customer_entity'), 'website_id')
            ->where('entity_id = ?', $customerId);

        return (int) $connection->fetchOne($select);
    }

    /**
     * Owner of a store credit balance.
     *
     * @param int $balanceId
     * @return int
     */
    public function balanceOwner(int $balanceId): int
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('magento_customerbalance'), 'customer_id')
            ->where('balance_id = ?', $balanceId);

        return (int) $connection->fetchOne($select);
    }

    /**
     * Customers of one segment with their names.
     *
     * @param int $segmentId
     * @param int $limit 0 for all.
     * @param int $offset
     * @return array
     */
    public function customers(int $segmentId, int $limit = 0, int $offset = 0): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(['c' => $this->table('magento_customersegment_customer')], ['website_id', 'added_date'])
            ->join(
                ['e' => $this->table('customer_entity')],
                'e.entity_id = c.customer_id',
                ['entity_id', 'firstname', 'lastname', 'email', 'group_id', 'created_at']
            )
            ->where('c.segment_id = ?', $segmentId)
            ->order(['e.entity_id', 'c.website_id']);
        if ($limit > 0) {
            $select->limit($limit, $offset);
        }

        return $connection->fetchAll($select);
    }

    /**
     * Number of rows of a segment.
     *
     * @param int $segmentId
     * @return int
     */
    public function count(int $segmentId): int
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('magento_customersegment_customer'), 'COUNT(DISTINCT customer_id)')
            ->where('segment_id = ?', $segmentId);

        return (int) $connection->fetchOne($select);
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
}
