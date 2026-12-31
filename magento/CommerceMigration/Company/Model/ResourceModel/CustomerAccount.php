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
 * The little the company screens need of a customer. Loading the whole record would also load every custom
 * attribute, and one broken attribute of another module would then break company screens.
 */
class CustomerAccount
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
     * Find id.
     *
     * @param string $email
     * @param int $websiteId
     * @return int Zero when there is none.
     */
    public function findId(string $email, int $websiteId): int
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->table(), ['entity_id'])
            ->where('email = ?', $email)
            ->where('website_id = ?', $websiteId);

        return (int) $connection->fetchOne($select);
    }

    /**
     * Get.
     *
     * @param int $customerId
     * @return array{email: string, website_id: string}|null
     */
    public function get(int $customerId): ?array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->table(), ['email', 'website_id'])
            ->where('entity_id = ?', $customerId);
        $row = $connection->fetchRow($select);

        return $row ?: null;
    }

    /**
     * Table name with the prefix.
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resourceConnection->getTableName('customer_entity');
    }
}
