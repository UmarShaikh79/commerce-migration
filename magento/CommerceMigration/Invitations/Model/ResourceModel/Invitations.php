<?php
/**
 * @package CommerceMigration_Invitations
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Invitations\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * Stored invitations, their sending history and what invited customers did.
 */
class Invitations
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
     * All the invitations.
     *
     * @param int|null $customerId Only those this customer sent.
     * @return array<int, array<string, mixed>>
     */
    public function all(?int $customerId = null): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('magento_invitation'))
            ->order('invitation_id DESC')
            ->limit(200);
        if ($customerId !== null) {
            $select->where('customer_id = ?', $customerId);
        }

        return $connection->fetchAll($select);
    }

    /**
     * @param int $invitationId
     * @return array The invitation; empty when there is none.
     */
    public function find(int $invitationId): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()->from($this->table('magento_invitation'))
            ->where('invitation_id = ?', $invitationId);

        return $connection->fetchRow($select) ?: [];
    }

    /**
     * An invitation nobody has used yet.
     *
     * @param int $invitationId
     * @param string $code
     * @return array<string, mixed>
     */
    public function findOpen(int $invitationId, string $code): array
    {
        $connection = $this->resource->getConnection();
        $select = $connection->select()
            ->from($this->table('magento_invitation'))
            ->where('invitation_id = ?', $invitationId)
            ->where('protection_code = ?', $code)
            ->where('status IN (?)', ['new', 'sent']);

        return $connection->fetchRow($select) ?: [];
    }

    /**
     * Insert the invitations.
     *
     * @param array<string,mixed> $row
     * @return int
     */
    public function insert(array $row): int
    {
        $connection = $this->resource->getConnection();
        $connection->insert($this->table('magento_invitation'), $row);
        $id = (int) $connection->lastInsertId($this->table('magento_invitation'));
        $this->history($id, (string) $row['status']);

        return $id;
    }

    /**
     * Update the invitations.
     *
     * @param int $invitationId
     * @param array<string,mixed> $values With the new status.
     * @return void
     */
    public function update(int $invitationId, array $values): void
    {
        $this->resource->getConnection()->update(
            $this->table('magento_invitation'),
            $values,
            ['invitation_id = ?' => $invitationId]
        );
        $this->history($invitationId, (string) $values['status']);
    }

    /**
     * Track the invitations.
     *
     * @param int $inviterId
     * @param int $referralId
     * @return void
     */
    public function track(int $inviterId, int $referralId): void
    {
        $this->resource->getConnection()->insertOnDuplicate(
            $this->table('magento_invitation_track'),
            ['inviter_id' => $inviterId, 'referral_id' => $referralId],
            ['referral_id']
        );
    }

    /**
     * History the invitations.
     *
     * @param int $invitationId
     * @param string $status
     * @return void
     */
    private function history(int $invitationId, string $status): void
    {
        $this->resource->getConnection()->insert(
            $this->table('magento_invitation_status_history'),
            ['invitation_id' => $invitationId, 'status' => $status]
        );
    }

    /**
     * Table the invitations.
     *
     * @param string $name
     * @return string
     */
    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }
}
