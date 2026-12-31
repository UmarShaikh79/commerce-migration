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
 * Codes that are ready to be given to a new gift card.
 */
class CodePool
{
    public const FREE = 0;

    public const USED = 1;

    private const TABLE = 'magento_giftcardaccount_pool';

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
     * Codes already in the pool are left as they are.
     *
     * @param string[] $codes
     * @return int How many were new.
     */
    public function add(array $codes): int
    {
        $rows = array_map(static fn (string $code): array => [$code, self::FREE], $codes);

        return (int) $this->resourceConnection->getConnection()->insertArray(
            $this->table(),
            ['code', 'status'],
            $rows,
            \Magento\Framework\DB\Adapter\AdapterInterface::INSERT_IGNORE
        );
    }

    /**
     * Takes one free code and marks it used. Call inside a transaction: the row stays locked until it ends.
     *
     * @return string Empty when no code is free.
     */
    public function take(): string
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->table(), ['code'])
            ->where('status = ?', self::FREE)
            ->limit(1)
            ->forUpdate(true);
        $code = (string) $connection->fetchOne($select);
        if ($code !== '') {
            $connection->update($this->table(), ['status' => self::USED], ['code = ?' => $code]);
        }

        return $code;
    }

    /**
     * Count free.
     *
     * @return int
     */
    public function countFree(): int
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->table(), ['COUNT(*)'])
            ->where('status = ?', self::FREE);

        return (int) $connection->fetchOne($select);
    }

    /**
     * Table.
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resourceConnection->getTableName(self::TABLE);
    }
}
