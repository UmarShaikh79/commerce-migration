<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\ResourceModel;

use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\InputException;

/**
 * The paged, filtered reads of the API.
 */
class Lists
{
    private const COLUMNS = [
        'company' => [
            'entity_id', 'status', 'company_name', 'legal_name', 'company_email', 'vat_tax_id', 'reseller_id', 'city',
            'country_id', 'region_id', 'postcode', 'telephone', 'customer_group_id', 'sales_representative_id',
            'super_user_id',
        ],
        'company_team' => ['team_id', 'name', 'description'],
        'company_roles' => ['role_id', 'role_name', 'company_id', 'sort_order'],
    ];

    private const ALIASES = [
        'id' => ['company' => 'entity_id', 'company_team' => 'team_id', 'company_roles' => 'role_id'],
    ];

    private const CONDITIONS = [
        'eq' => '= ?', 'neq' => '!= ?', 'like' => 'LIKE ?', 'in' => 'IN (?)', 'nin' => 'NOT IN (?)', 'gt' => '> ?',
        'lt' => '< ?', 'gteq' => '>= ?', 'lteq' => '<= ?',
    ];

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
     * Filters of one group are alternatives; the groups all apply.
     *
     * @param string $table
     * @param SearchCriteriaInterface $criteria
     * @return array{0: array<int, array<string, mixed>>, 1: int} The page and the number of matches.
     * @throws InputException
     */
    public function find(string $table, SearchCriteriaInterface $criteria): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()->from($this->resource->getTableName($table));
        foreach ($criteria->getFilterGroups() ?: [] as $group) {
            $alternatives = [];
            foreach ($group->getFilters() ?: [] as $filter) {
                $column = $this->column($table, (string) $filter->getField());
                $type = (string) ($filter->getConditionType() ?: 'eq');
                if (!isset(self::CONDITIONS[$type])) {
                    throw new InputException(__('The condition "%1" is not known.', $type));
                }

                $value = in_array($type, ['in', 'nin'], true)
                    ? explode(',', (string) $filter->getValue())
                    : $filter->getValue();
                $alternatives[] = $connection->quoteInto($column . ' ' . self::CONDITIONS[$type], $value);
            }

            if ($alternatives !== []) {
                $select->where(implode(' OR ', $alternatives));
            }
        }

        $count = clone $select;
        $count->reset(\Magento\Framework\DB\Select::COLUMNS)->columns(new \Zend_Db_Expr('COUNT(*)'));
        $total = (int) $connection->fetchOne($count);
        foreach ($criteria->getSortOrders() ?: [] as $order) {
            $direction = strtoupper((string) $order->getDirection()) === 'DESC' ? 'DESC' : 'ASC';
            $select->order($this->column($table, (string) $order->getField()) . ' ' . $direction);
        }

        $size = (int) $criteria->getPageSize() ?: 20;
        $select->limitPage(max(1, (int) $criteria->getCurrentPage()), min($size, 300));

        return [$connection->fetchAll($select), $total];
    }

    /**
     * Column the lists.
     *
     * @param string $table
     * @param string $field
     * @return string
     */
    private function column(string $table, string $field): string
    {
        $column = self::ALIASES[$field][$table] ?? $field;
        if (!in_array($column, self::COLUMNS[$table], true)) {
            throw new InputException(__('The field "%1" cannot be used.', $field));
        }

        return $column;
    }
}
