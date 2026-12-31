<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * All reading and writing of the two requisition list tables.
 */
class Lists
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
     * A customer's lists with the number of items in each.
     *
     * @param int $customerId
     * @return array<int, array<string, mixed>>
     */
    public function ofCustomer(int $customerId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(['l' => $this->table('requisition_list')])
            ->joinLeft(
                ['i' => $this->table('requisition_list_item')],
                'i.requisition_list_id = l.entity_id',
                ['items' => 'COUNT(i.item_id)']
            )
            ->where('l.customer_id = ?', $customerId)
            ->group('l.entity_id')
            ->order('l.name');

        return $connection->fetchAll($select);
    }

    /**
     * One list, only when it belongs to the customer.
     *
     * @param int $listId
     * @param int $customerId
     * @return array<string, mixed>
     */
    public function find(int $listId, int $customerId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('requisition_list'))
            ->where('entity_id = ?', $listId)
            ->where('customer_id = ?', $customerId);

        return $connection->fetchRow($select) ?: [];
    }

    /**
     * Add a list.
     *
     * @param int $customerId
     * @param string $name
     * @param string $description
     * @return int
     */
    public function insert(int $customerId, string $name, string $description): int
    {
        $connection = $this->resource->getConnection();
        $connection->insert($this->table('requisition_list'), [
            'customer_id' => $customerId,
            'name' => $name,
            'description' => $description,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);

        return (int) $connection->lastInsertId($this->table('requisition_list'));
    }

    /**
     * Change a list.
     *
     * @param int $listId
     * @param array<string,string> $values
     * @return void
     */
    public function update(int $listId, array $values = []): void
    {
        $values['updated_at'] = gmdate('Y-m-d H:i:s');
        $where = ['entity_id = ?' => $listId];
        $this->resource->getConnection()->update($this->table('requisition_list'), $values, $where);
    }

    /**
     * Remove a list. Its items go with it.
     *
     * @param int $listId
     * @return void
     */
    public function delete(int $listId): void
    {
        $this->resource->getConnection()->delete($this->table('requisition_list'), ['entity_id = ?' => $listId]);
    }

    /**
     * The items of a list, oldest first.
     *
     * @param int $listId
     * @return array<int, array<string, mixed>>
     */
    public function items(int $listId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('requisition_list_item'))
            ->where('requisition_list_id = ?', $listId)
            ->order('item_id');

        return $connection->fetchAll($select);
    }

    /**
     * Add an item.
     *
     * @param array<string,mixed> $row
     * @return void
     */
    public function insertItem(array $row): void
    {
        $this->resource->getConnection()->insert($this->table('requisition_list_item'), $row);
    }

    /**
     * Update item.
     *
     * @param int $listId
     * @param int $itemId
     * @param array<string,mixed> $values
     * @return void
     */
    public function updateItem(int $listId, int $itemId, array $values): void
    {
        $where = ['item_id = ?' => $itemId, 'requisition_list_id = ?' => $listId];
        $this->resource->getConnection()->update($this->table('requisition_list_item'), $values, $where);
    }

    /**
     * Change the quantity of an item of one list.
     *
     * @param int $listId
     * @param int $itemId
     * @param float $qty
     * @return void
     */
    public function updateQty(int $listId, int $itemId, float $qty): void
    {
        $where = ['item_id = ?' => $itemId, 'requisition_list_id = ?' => $listId];
        $this->resource->getConnection()->update($this->table('requisition_list_item'), ['qty' => $qty], $where);
    }

    /**
     * Remove an item of one list.
     *
     * @param int $listId
     * @param int $itemId
     * @return void
     */
    public function deleteItem(int $listId, int $itemId): void
    {
        $where = ['item_id = ?' => $itemId, 'requisition_list_id = ?' => $listId];
        $this->resource->getConnection()->delete($this->table('requisition_list_item'), $where);
    }

    /**
     * Table name with the store's prefix.
     *
     * @param string $name
     * @return string
     */
    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }
}
