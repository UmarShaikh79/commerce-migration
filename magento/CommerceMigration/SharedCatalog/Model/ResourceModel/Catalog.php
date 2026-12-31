<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Model\ResourceModel;

use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;

/**
 * The shared_catalog table.
 */
class Catalog
{
    public const TYPE_CUSTOM = 0;
    public const TYPE_PUBLIC = 1;

    private const COLUMNS = [
        'entity_id', 'name', 'description', 'customer_group_id', 'type', 'created_at', 'created_by', 'store_id',
    ];

    /** @var \Magento\Framework\App\ResourceConnection */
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
     * One catalog, empty when there is none.
     *
     * @param int $catalogId
     * @return array<string, mixed>
     */
    public function find(int $catalogId): array
    {
        return $this->fetch('entity_id', $catalogId);
    }

    /**
     * The catalog of a customer group.
     *
     * @param int $groupId
     * @return array<string, mixed>
     */
    public function ofGroup(int $groupId): array
    {
        return $this->fetch('customer_group_id', $groupId);
    }

    /**
     * The catalog with this name.
     *
     * @param string $name
     * @return array<string, mixed>
     */
    public function named(string $name): array
    {
        return $this->fetch('name', $name);
    }

    /**
     * The public catalog.
     *
     * @return array<string, mixed>
     */
    public function publicCatalog(): array
    {
        return $this->fetch('type', self::TYPE_PUBLIC);
    }

    /**
     * The customer groups that have a catalog.
     *
     * @return int[]
     */
    public function groupIds(): array
    {
        $select = $this->connection()->select()->from($this->table(), ['customer_group_id']);

        return array_map('intval', $this->connection()->fetchCol($select));
    }

    /**
     * Every catalog with how many products and companies it holds.
     *
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $connection = $this->connection();
        $products = $connection->select()
            ->from(['i' => $this->resource->getTableName('shared_catalog_product_item')], ['COUNT(*)'])
            ->where('i.customer_group_id = c.customer_group_id');
        $companies = $connection->select()
            ->from(['m' => $this->resource->getTableName('company')], ['COUNT(*)'])
            ->where('m.customer_group_id = c.customer_group_id');
        $select = $connection->select()
            ->from(['c' => $this->table()])
            ->columns(['products' => $products, 'companies' => $companies])
            ->order('c.name');

        return $connection->fetchAll($select);
    }

    /**
     * The catalogs a search asks for, and how many there are in all.
     *
     * @param SearchCriteriaInterface $criteria
     * @return array{0: array<int, array<string, mixed>>, 1: int}
     */
    public function search(SearchCriteriaInterface $criteria): array
    {
        $connection = $this->connection();
        $select = $connection->select()->from($this->table());
        foreach ((array) $criteria->getFilterGroups() as $group) {
            $this->addFilters($select, (array) $group->getFilters());
        }
        $count = clone $select;
        $count->reset(Select::COLUMNS)->columns('COUNT(*)');
        $total = (int) $connection->fetchOne($count);
        foreach ((array) $criteria->getSortOrders() as $order) {
            $field = (string) $order->getField();
            if (in_array($field, self::COLUMNS, true)) {
                $select->order($field . ($order->getDirection() === 'DESC' ? ' DESC' : ' ASC'));
            }
        }
        if ($criteria->getPageSize()) {
            $select->limitPage(max(1, (int) $criteria->getCurrentPage()), (int) $criteria->getPageSize());
        }

        return [$connection->fetchAll($select), $total];
    }

    /**
     * Adds a catalog or changes it.
     *
     * @param int $catalogId 0 for a new one.
     * @param array<string,mixed> $row
     * @return int
     */
    public function save(int $catalogId, array $row): int
    {
        $connection = $this->connection();
        if ($catalogId === 0) {
            $connection->insert($this->table(), $row);

            return (int) $connection->lastInsertId($this->table());
        }
        $connection->update($this->table(), $row, ['entity_id = ?' => $catalogId]);

        return $catalogId;
    }

    /**
     * Removes a catalog.
     *
     * @param int $catalogId
     * @return void
     */
    public function delete(int $catalogId): void
    {
        $this->connection()->delete($this->table(), ['entity_id = ?' => $catalogId]);
    }

    /**
     * Adds the filters of one group, any of which may match.
     *
     * @param Select $select
     * @param \Magento\Framework\Api\Filter[] $filters
     * @return void
     */
    private function addFilters(Select $select, array $filters): void
    {
        $any = [];
        foreach ($filters as $filter) {
            $field = (string) $filter->getField();
            if (!in_array($field, self::COLUMNS, true)) {
                continue;
            }
            $type = (string) ($filter->getConditionType() ?: 'eq');
            $any[] = $this->connection()->prepareSqlCondition($field, [$type => $filter->getValue()]);
        }
        if ($any !== []) {
            $select->where(implode(' OR ', $any));
        }
    }

    /**
     * The first row where a column has a value.
     *
     * @param string $column
     * @param int|string $value
     * @return array<string, mixed>
     */
    private function fetch(string $column, $value): array
    {
        $select = $this->connection()->select()->from($this->table())->where($column . ' = ?', $value);

        return $this->connection()->fetchRow($select) ?: [];
    }

    /**
     * Connection the catalog.
     *
     * @return \Magento\Framework\DB\Adapter\AdapterInterface
     */
    private function connection()
    {
        return $this->resource->getConnection();
    }

    /**
     * Table the catalog.
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resource->getTableName('shared_catalog');
    }
}
