<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Model\ResourceModel;

use CommerceMigration\NegotiableQuote\Data\Member;
use Magento\Framework\App\ResourceConnection;

/**
 * Reads who a customer is in their company.
 */
class Members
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
     * The customer as a member.
     *
     * @param int $customerId
     * @return Member
     */
    public function of(int $customerId): Member
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from(['m' => $this->table('company_advanced_customer_entity')], ['company_id'])
            ->join(['c' => $this->table('company')], 'c.entity_id = m.company_id', ['super_user_id'])
            ->where('m.customer_id = ?', $customerId);
        $row = $connection->fetchRow($select);
        if (!$row) {
            return new Member($customerId);
        }

        $select = $connection->select()
            ->from($this->table('company_user_roles'), ['role_id'])
            ->where('user_id = ?', $customerId);
        $roleId = (int) $connection->fetchOne($select);
        $select = $connection->select()
            ->from(['s' => $this->table('company_structure')], [])
            ->join(['p' => $this->table('company_structure')], 'p.structure_id = s.parent_id', ['entity_id'])
            ->where('s.entity_id = ?', $customerId)
            ->where('s.entity_type = ?', 0)
            ->where('p.entity_type = ?', 0);
        $managerId = (int) $connection->fetchOne($select);
        $admin = (int) $row['super_user_id'] === $customerId;

        return new Member($customerId, (int) $row['company_id'], $roleId, $admin, $managerId);
    }

    /**
     * A company's name.
     *
     * @param int $companyId
     * @return string
     */
    public function companyName(int $companyId): string
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('company'), ['company_name'])
            ->where('entity_id = ?', $companyId);

        return (string) $connection->fetchOne($select);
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
