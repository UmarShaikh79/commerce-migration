<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * The record of every change to a gift card. Rows are only added.
 */
class History
{
    private const TABLE = 'magento_giftcardaccount_history';

    /** @var \Magento\Framework\App\ResourceConnection */
    private ResourceConnection $resourceConnection;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(ResourceConnection $resourceConnection)
    {
        $this->resourceConnection = $resourceConnection;
    }

    /**
     * Add.
     *
     * @param array $row Column => value.
     * @return void
     */
    public function add(array $row): void
    {
        $this->resourceConnection->getConnection()->insert(
            $this->resourceConnection->getTableName(self::TABLE),
            $row
        );
    }

    /**
     * Newest first.
     *
     * @param int $accountId
     * @param int $limit
     * @return array<int, array<string, mixed>>
     */
    public function listFor(int $accountId, int $limit = 200): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->resourceConnection->getTableName(self::TABLE))
            ->where('giftcardaccount_id = ?', $accountId)
            ->order('history_id DESC')
            ->limit($limit);

        return $connection->fetchAll($select);
    }
}
