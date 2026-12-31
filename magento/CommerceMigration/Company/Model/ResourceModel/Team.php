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
 * Teams of a company tree.
 */
class Team
{
    /** @var ResourceConnection */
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
     * Find the team.
     *
     * @param int $teamId
     * @return array<string, mixed>|null
     */
    public function find(int $teamId): ?array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()->from($this->table())->where('team_id = ?', $teamId);

        return $connection->fetchRow($select) ?: null;
    }

    /**
     * Insert the team.
     *
     * @param string $name
     * @param string $description
     * @return int
     */
    public function insert(string $name, string $description): int
    {
        $connection = $this->resourceConnection->getConnection();
        $connection->insert($this->table(), ['name' => $name, 'description' => $description]);

        return (int) $connection->lastInsertId($this->table());
    }

    /**
     * Update the team.
     *
     * @param int $teamId
     * @param string $name
     * @param string $description
     * @return void
     */
    public function update(int $teamId, string $name, string $description): void
    {
        $this->resourceConnection->getConnection()->update(
            $this->table(),
            ['name' => $name, 'description' => $description],
            ['team_id = ?' => $teamId]
        );
    }

    /**
     * Delete the team.
     *
     * @param int $teamId
     * @return void
     */
    public function delete(int $teamId): void
    {
        $this->resourceConnection->getConnection()->delete($this->table(), ['team_id = ?' => $teamId]);
    }

    /**
     * Table the team.
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resourceConnection->getTableName('company_team');
    }
}
