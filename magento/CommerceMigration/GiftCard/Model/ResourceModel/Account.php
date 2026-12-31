<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\ResourceModel;

use CommerceMigration\GiftCard\Api\Data\AccountInterface;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * The gift card account table.
 */
class Account extends AbstractDb
{
    /**
     * Reads a row and holds it until the transaction ends.
     *
     * @param int $accountId
     * @return array<string, mixed> Empty when there is no such account.
     */
    public function lock(int $accountId): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable())
            ->where('giftcardaccount_id = ?', $accountId)
            ->forUpdate(true);

        return $connection->fetchRow($select) ?: [];
    }

    /**
     * Find id by code.
     *
     * @param string $code
     * @return int Zero when no card has the code.
     */
    public function findIdByCode(string $code): int
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['giftcardaccount_id'])
            ->where('code = ?', $code)
            ->limit(1);

        return (int) $connection->fetchOne($select);
    }

    /**
     * Write balance.
     *
     * @param int $accountId
     * @param string $balance
     * @param int $state
     * @return void
     */
    public function writeBalance(int $accountId, string $balance, int $state): void
    {
        $this->getConnection()->update(
            $this->getMainTable(),
            ['balance' => $balance, 'state' => $state],
            ['giftcardaccount_id = ?' => $accountId]
        );
    }

    /**
     * Marks the cards of a website as expired, or as usable again when their date was moved.
     *
     * @param int $websiteId
     * @param string $today Y-m-d on that website.
     * @return void
     */
    public function updateExpiryStates(int $websiteId, string $today): void
    {
        $connection = $this->getConnection();
        $connection->update(
            $this->getMainTable(),
            ['state' => AccountInterface::STATE_EXPIRED],
            [
                'website_id = ?' => $websiteId,
                'state = ?' => AccountInterface::STATE_AVAILABLE,
                'date_expires < ?' => $today,
            ]
        );
        $connection->update(
            $this->getMainTable(),
            ['state' => AccountInterface::STATE_AVAILABLE],
            [
                'website_id = ?' => $websiteId,
                'state = ?' => AccountInterface::STATE_EXPIRED,
                'date_expires >= ?' => $today,
            ]
        );
    }

    /**
     * Construct.
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init('magento_giftcardaccount', 'giftcardaccount_id');
    }
}
