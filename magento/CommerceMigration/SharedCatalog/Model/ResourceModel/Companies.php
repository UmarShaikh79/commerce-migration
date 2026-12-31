<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * The companies that sit in a customer group.
 */
class Companies
{
    /** @var ResourceConnection */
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
     * In group.
     *
     * @param int $groupId
     * @return int[]
     */
    public function inGroup(int $groupId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('company'), ['entity_id'])
            ->where('customer_group_id = ?', $groupId);

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Every company with its group, for the admin screen.
     *
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('company'), ['entity_id', 'company_name', 'customer_group_id'])
            ->order('company_name');

        return $connection->fetchAll($select);
    }
}
