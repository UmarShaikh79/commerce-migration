<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Select;

/**
 * Which company an order or a customer belongs to.
 */
class CompanyNames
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
     * Of order.
     *
     * @param int $orderId
     * @return array<string, mixed>|null company_id and company_name as they were when the order was placed.
     */
    public function ofOrder(int $orderId): ?array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('company_order_entity'), ['company_id', 'company_name'])
            ->where('order_id = ?', $orderId);

        return $connection->fetchRow($select) ?: null;
    }

    /**
     * Adds the company_name column to the order grid.
     *
     * @param Select $select
     * @return void
     */
    public function joinOrders(Select $select): void
    {
        $select->joinLeft(
            ['commerce_order_company' => $this->resource->getTableName('company_order_entity')],
            'commerce_order_company.order_id = main_table.entity_id',
            ['company_name' => 'commerce_order_company.company_name']
        );
    }

    /**
     * Adds the company_name column to the customer grid.
     *
     * @param Select $select
     * @return void
     */
    public function joinCustomers(Select $select): void
    {
        $select->joinLeft(
            ['commerce_member' => $this->resource->getTableName('company_advanced_customer_entity')],
            'commerce_member.customer_id = main_table.entity_id',
            []
        )->joinLeft(
            ['commerce_company' => $this->resource->getTableName('company')],
            'commerce_company.entity_id = commerce_member.company_id',
            ['company_name' => 'commerce_company.company_name']
        );
    }
}
