<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * The customers of one company.
 */
class CompanyUsers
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
     * Ids the company users.
     *
     * @param int $companyId
     * @return int[]
     */
    public function ids(int $companyId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->resource->getTableName('company_advanced_customer_entity'), ['customer_id'])
            ->where('company_id = ?', $companyId);

        return array_map('intval', $connection->fetchCol($select));
    }
}
