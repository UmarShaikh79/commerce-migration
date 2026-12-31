<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\ResourceModel;

use Magento\Framework\Api\SearchCriteriaInterface;
use CommerceMigration\Returns\Data\Rma;
use CommerceMigration\Returns\Data\RmaItem;
use CommerceMigration\Returns\Data\Track;
use CommerceMigration\Returns\Mapper\RmaMapper;
use Magento\Framework\App\ResourceConnection;

/**
 * Returns with their lines, history and parcels.
 */
class Returns extends Connection
{
    /** @var RmaMapper */
    private RmaMapper $mapper;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     * @param RmaMapper $mapper
     */
    public function __construct(ResourceConnection $resource, RmaMapper $mapper)
    {
        parent::__construct($resource);
        $this->mapper = $mapper;
    }

    /**
     * One return.
     *
     * @param int $returnId
     * @return Rma|null
     */
    public function find(int $returnId): ?Rma
    {
        $select = $this->db()->select()->from($this->table('magento_rma'))->where('entity_id = ?', $returnId);
        $row = $this->db()->fetchRow($select);

        return $row ? $this->mapper->rma($row) : null;
    }

    /**
     * The newest returns, as the grid table holds them.
     *
     * @param array<string,int|string> $where Column and value.
     * @return array<int, array<string, mixed>>
     */
    public function listed(array $where = []): array
    {
        $select = $this->db()->select()->from($this->table('magento_rma_grid'))->order('entity_id DESC')->limit(200);
        foreach ($where as $column => $value) {
            $select->where($this->db()->quoteIdentifier($column) . ' = ?', $value);
        }

        return $this->db()->fetchAll($select);
    }

    /**
     * Stores a new return; the number is the id with leading zeros.
     *
     * @param Rma $rma
     * @param string $orderDate
     * @param string $customerName
     * @return void
     */
    public function create(Rma $rma, string $orderDate, string $customerName): void
    {
        $common = [
            'status' => $rma->status,
            'order_id' => $rma->orderId,
            'order_increment_id' => $rma->orderIncrementId,
            'store_id' => $rma->storeId,
            'customer_id' => $rma->customerId ?: null,
            'date_requested' => $rma->dateRequested,
        ];
        $this->db()->insert(
            $this->table('magento_rma'),
            $common + ['customer_custom_email' => $rma->customEmail ?: null]
        );
        $rma->id = (int) $this->db()->lastInsertId($this->table('magento_rma'));
        $rma->incrementId = str_pad((string) $rma->id, 9, '0', STR_PAD_LEFT);
        $where = ['entity_id = ?' => $rma->id];
        $this->db()->update($this->table('magento_rma'), ['increment_id' => $rma->incrementId], $where);
        $this->db()->insert($this->table('magento_rma_grid'), $common + [
            'entity_id' => $rma->id,
            'increment_id' => $rma->incrementId,
            'order_date' => $orderDate,
            'customer_name' => $customerName,
        ]);
    }

    /**
     * Adds a line.
     *
     * @param RmaItem $item
     * @return void
     */
    public function addItem(RmaItem $item): void
    {
        $this->db()->insert($this->table('magento_rma_item_entity'), [
            'rma_entity_id' => $item->rmaId,
            'order_item_id' => $item->orderItemId,
            'qty_requested' => $item->qtyRequested,
            'is_qty_decimal' => (int) $item->decimal,
            'status' => $item->status,
            'product_name' => $item->name,
            'product_sku' => $item->sku,
            'product_admin_name' => $item->name,
            'product_admin_sku' => $item->sku,
        ]);
        $item->id = (int) $this->db()->lastInsertId($this->table('magento_rma_item_entity'));
    }

    /**
     * Stores a line's status and quantities.
     *
     * @param RmaItem $item
     * @return void
     */
    public function updateItem(RmaItem $item): void
    {
        $this->db()->update($this->table('magento_rma_item_entity'), [
            'status' => $item->status,
            'qty_authorized' => $item->qtyAuthorized,
            'qty_returned' => $item->qtyReturned,
            'qty_approved' => $item->qtyApproved,
        ], ['entity_id = ?' => $item->id]);
    }

    /**
     * The lines of a return.
     *
     * @param int $returnId
     * @return RmaItem[]
     */
    public function items(int $returnId): array
    {
        $select = $this->db()->select()
            ->from($this->table('magento_rma_item_entity'))
            ->where('rma_entity_id = ?', $returnId)
            ->order('entity_id');

        return array_map([$this->mapper, 'item'], $this->db()->fetchAll($select));
    }

    /**
     * How many of each ordered item are in returns that are not closed.
     *
     * @param int $orderId
     * @return array<int, float> Quantity per order item id.
     */
    public function requested(int $orderId): array
    {
        $select = $this->db()->select()
            ->from(['i' => $this->table('magento_rma_item_entity')], ['order_item_id', 'SUM(i.qty_requested)'])
            ->join(['r' => $this->table('magento_rma')], 'r.entity_id = i.rma_entity_id', [])
            ->where('r.order_id = ?', $orderId)
            ->where("COALESCE(r.status, '') <> ?", 'closed')
            ->group('i.order_item_id');

        return array_map('floatval', $this->db()->fetchPairs($select));
    }

    /**
     * Counts approved units on the order line, as Commerce does.
     *
     * @param int $orderItemId
     * @param float $change
     * @return void
     */
    public function addReturnedToOrder(int $orderItemId, float $change): void
    {
        $this->db()->update(
            $this->table('sales_order_item'),
            ['qty_returned' => new \Zend_Db_Expr('COALESCE(qty_returned, 0) + ' . $change)],
            ['item_id = ?' => $orderItemId]
        );
    }

    /**
     * Sets the status of a return.
     *
     * @param int $returnId
     * @param string $status
     * @return void
     */
    public function setStatus(int $returnId, string $status): void
    {
        $where = ['entity_id = ?' => $returnId];
        $this->db()->update($this->table('magento_rma'), ['status' => $status], $where);
        $this->db()->update($this->table('magento_rma_grid'), ['status' => $status], $where);
    }

    /**
     * Adds to the history.
     *
     * @param int $returnId
     * @param string $comment
     * @param string $status
     * @param bool $admin
     * @param bool $visible
     * @param bool $notified
     * @return void
     */
    public function addComment(
        int $returnId,
        string $comment,
        string $status,
        bool $admin,
        bool $visible = true,
        bool $notified = false
    ): void {
        $this->db()->insert($this->table('magento_rma_status_history'), [
            'rma_entity_id' => $returnId,
            'comment' => $comment,
            'status' => $status,
            'is_admin' => (int) $admin,
            'is_visible_on_front' => (int) $visible,
            'is_customer_notified' => (int) $notified,
        ]);
    }

    /**
     * The history.
     *
     * @param int $returnId
     * @param bool $visibleOnly Only what the customer may see.
     * @return array<int, array<string, mixed>>
     */
    public function comments(int $returnId, bool $visibleOnly): array
    {
        $select = $this->db()->select()
            ->from($this->table('magento_rma_status_history'))
            ->where('rma_entity_id = ?', $returnId)
            ->order('entity_id');
        if ($visibleOnly) {
            $select->where('is_visible_on_front = ?', 1);
        }

        return $this->db()->fetchAll($select);
    }

    /**
     * Adds a parcel.
     *
     * @param Track $track
     * @return void
     */
    public function addTrack(Track $track): void
    {
        $this->db()->insert($this->table('magento_rma_shipping_label'), [
            'rma_entity_id' => $track->rmaId,
            'track_number' => $track->number,
            'carrier_code' => $track->carrierCode,
            'carrier_title' => $track->carrierTitle,
            'is_admin' => (int) $track->byAdmin,
        ]);
    }

    /**
     * The parcels.
     *
     * @param int $returnId
     * @return Track[]
     */
    public function tracks(int $returnId): array
    {
        $select = $this->db()->select()
            ->from($this->table('magento_rma_shipping_label'))
            ->where('rma_entity_id = ?', $returnId)
            ->where('track_number IS NOT NULL')
            ->order('entity_id');

        return array_map([$this->mapper, 'track'], $this->db()->fetchAll($select));
    }

    /**
     * Removes a parcel.
     *
     * @param int $returnId
     * @param int $trackId
     * @param bool $anyone Also one the store added.
     * @return void
     */
    public function deleteTrack(int $returnId, int $trackId, bool $anyone): void
    {
        $where = ['entity_id = ?' => $trackId, 'rma_entity_id = ?' => $returnId];
        if (!$anyone) {
            $where['is_admin = ?'] = 0;
        }

        $this->db()->delete($this->table('magento_rma_shipping_label'), $where);
    }

    /**
     * Returns that match the filters of an API search; a filter on an unknown field matches nothing.
     *
     * @param SearchCriteriaInterface $criteria
     * @return array{rmas: Rma[], total: int}
     */
    public function search(SearchCriteriaInterface $criteria): array
    {
        $fields = ['entity_id', 'increment_id', 'order_id', 'order_increment_id', 'store_id', 'customer_id',
            'status', 'date_requested'];
        $select = $this->db()->select()->from($this->table('magento_rma'), ['entity_id']);
        foreach ((array) $criteria->getFilterGroups() as $group) {
            $any = [];
            foreach ((array) $group->getFilters() as $filter) {
                $condition = [($filter->getConditionType() ?: 'eq') => $filter->getValue()];
                $any[] = in_array($filter->getField(), $fields, true)
                    ? $this->db()->prepareSqlCondition($filter->getField(), $condition)
                    : '0';
            }

            if ($any) {
                $select->where(implode(' OR ', $any));
            }
        }

        $total = count($this->db()->fetchCol($select));
        foreach ((array) $criteria->getSortOrders() as $order) {
            if (in_array($order->getField(), $fields, true)) {
                $select->order($order->getField() . ($order->getDirection() === 'DESC' ? ' DESC' : ' ASC'));
            }
        }

        if ($criteria->getPageSize()) {
            $select->limitPage(max(1, (int) $criteria->getCurrentPage()), (int) $criteria->getPageSize());
        }

        return ['rmas' => array_map([$this, 'find'], array_map('intval', $this->db()->fetchCol($select))),
            'total' => $total];
    }

    /**
     * Removes a return; its lines, history and parcels go with it.
     *
     * @param int $returnId
     * @return void
     */
    public function delete(int $returnId): void
    {
        $this->transaction(function () use ($returnId) {
            $this->db()->delete($this->table('magento_rma_grid'), ['entity_id = ?' => $returnId]);
            $this->db()->delete($this->table('magento_rma'), ['entity_id = ?' => $returnId]);
        });
    }
}
