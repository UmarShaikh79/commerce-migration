<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * Which customer belongs to which company. A customer is in one company at most.
 */
class Member
{
    /** @var \Magento\Framework\App\ResourceConnection */
    private ResourceConnection $resourceConnection;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(
        ResourceConnection $resourceConnection
    ) {
        $this->resourceConnection = $resourceConnection;
    }

    /**
     * The customer's membership. Commerce also keeps a row, with company 0, for customers in no company.
     *
     * @param int $customerId
     * @return array<string, mixed>|null
     */
    public function find(int $customerId): ?array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->table())
            ->where('customer_id = ?', $customerId)
            ->where('company_id > ?', 0);
        $row = $connection->fetchRow($select);

        return $row ?: null;
    }

    /**
     * Links the customer. A row the customer already has, with company 0, is taken over.
     *
     * @param int $customerId
     * @param int $companyId
     * @param string $jobTitle
     * @return void
     */
    public function insert(int $customerId, int $companyId, string $jobTitle): void
    {
        $this->resourceConnection->getConnection()->insertOnDuplicate($this->table(), [
            'customer_id' => $customerId,
            'company_id' => $companyId,
            'job_title' => $jobTitle,
            'status' => 1,
        ], ['company_id', 'job_title', 'status']);
    }

    /**
     * Set details.
     *
     * @param int $customerId
     * @param string $jobTitle
     * @param string $telephone
     * @return void
     */
    public function setDetails(int $customerId, string $jobTitle, string $telephone): void
    {
        $this->resourceConnection->getConnection()->update(
            $this->table(),
            ['job_title' => $jobTitle, 'telephone' => $telephone],
            ['customer_id = ?' => $customerId]
        );
    }

    /**
     * For a user who just joined.
     *
     * @param int $customerId
     * @param int $groupId
     * @return void
     */
    public function setCustomerGroup(int $customerId, int $groupId): void
    {
        $this->resourceConnection->getConnection()->update(
            $this->resourceConnection->getTableName('customer_entity'),
            ['group_id' => $groupId],
            ['entity_id = ?' => $customerId]
        );
    }

    /**
     * Company users are priced by their company's customer group.
     *
     * @param int $companyId
     * @param int $groupId
     * @return void
     */
    public function applyCustomerGroup(int $companyId, int $groupId): void
    {
        $connection = $this->resourceConnection->getConnection();
        $members = $connection->select()
            ->from($this->table(), ['customer_id'])
            ->where('company_id = ?', $companyId);
        $connection->update(
            $this->resourceConnection->getTableName('customer_entity'),
            ['group_id' => $groupId],
            ['entity_id IN (?)' => $members, 'group_id <> ?' => $groupId]
        );
    }

    /**
     * Delete.
     *
     * @param int $customerId
     * @return void
     */
    public function delete(int $customerId): void
    {
        $this->resourceConnection->getConnection()->delete($this->table(), ['customer_id = ?' => $customerId]);
    }

    /**
     * Table name with the prefix.
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resourceConnection->getTableName('company_advanced_customer_entity');
    }
}
