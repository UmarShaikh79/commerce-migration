<?php
/**
 * @package CommerceMigration_OrderArchive
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\OrderArchive\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * Moves grid rows between the live lists and the archive.
 */
class Archive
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

    private const DOCUMENTS = ['order' => 'entity_id', 'invoice' => 'order_id',
        'shipment' => 'order_id', 'creditmemo' => 'order_id'];

    /**
     * Candidates the archive.
     *
     * @param string[] $statuses
     * @param string $before UTC.
     * @param int $limit
     * @return int[] Orders old enough to be archived.
     */
    public function candidates(array $statuses, string $before, int $limit): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('sales_order_grid'), 'entity_id')
            ->where('status IN (?)', $statuses)
            ->where('updated_at < ?', $before)
            ->limit($limit);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * @param int[] $orderIds Orders picked in the admin.
     * @param string[] $statuses
     * @return int[] Those in a status that may be archived.
     */
    public function eligible(array $orderIds, array $statuses): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('sales_order_grid'), 'entity_id')
            ->where('entity_id IN (?)', $orderIds)
            ->where('status IN (?)', $statuses);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Archive the archive.
     *
     * @param int[] $orderIds
     * @return void
     */
    public function archive(array $orderIds): void
    {
        foreach (self::DOCUMENTS as $document => $key) {
            $this->move(
                'sales_' . $document . '_grid',
                'magento_sales_' . $document . '_grid_archive',
                $key,
                $orderIds
            );
        }
    }

    /**
     * Restore the archive.
     *
     * @param int[] $orderIds
     * @return void
     */
    public function restore(array $orderIds): void
    {
        foreach (self::DOCUMENTS as $document => $key) {
            $this->move(
                'magento_sales_' . $document . '_grid_archive',
                'sales_' . $document . '_grid',
                $key,
                $orderIds
            );
        }
    }

    /**
     * Tells whether it is archived.
     *
     * @param int $orderId
     * @return bool
     */
    public function isArchived(int $orderId): bool
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('magento_sales_order_grid_archive'), 'entity_id')
            ->where('entity_id = ?', $orderId);

        return (bool) $connection->fetchOne($select);
    }

    /**
     * Latest the archive.
     *
     * @return array<int, array<string, mixed>>
     */
    public function latest(): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('magento_sales_order_grid_archive'))
            ->order('entity_id DESC')
            ->limit(200);

        return $connection->fetchAll($select);
    }

    /**
     * Copy the columns both tables have, then remove the source rows.
     *
     * @param string $from
     * @param string $to
     * @param string $key
     * @param int[] $orderIds
     * @return void
     */
    private function move(string $from, string $to, string $key, array $orderIds): void
    {
        if ($orderIds === []) {
            return;
        }

        $connection = $this->resource->getConnection();
        $from = $this->table($from);
        $to = $this->table($to);
        $columns = array_keys(array_intersect_key($connection->describeTable($from), $connection->describeTable($to)));
        $select = $connection->select()->from($from, $columns)->where($key . ' IN (?)', $orderIds);

        $connection->beginTransaction();
        try {
            $connection->query($connection->insertFromSelect(
                $select,
                $to,
                $columns,
                \Magento\Framework\DB\Adapter\AdapterInterface::INSERT_ON_DUPLICATE
            ));
            $connection->delete($from, [$key . ' IN (?)' => $orderIds]);
            $connection->commit();
        } catch (\Exception $exception) {
            $connection->rollBack();
            throw $exception;
        }
    }

    /**
     * Table the archive.
     *
     * @param string $name
     * @return string
     */
    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }
}
