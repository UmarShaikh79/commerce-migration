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
 * The company tree. A node is a customer or a team; its path lists the node ids from the root.
 */
class Structure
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
     * Find.
     *
     * @param int $structureId
     * @return array<string, mixed>|null
     */
    public function find(int $structureId): ?array
    {
        return $this->fetch(['structure_id = ?' => $structureId]);
    }

    /**
     * Find by customer.
     *
     * @param int $customerId
     * @return array<string, mixed>|null
     */
    public function findByCustomer(int $customerId): ?array
    {
        return $this->fetch(['entity_id = ?' => $customerId, 'entity_type = ?' => 0]);
    }

    /**
     * Find by team.
     *
     * @param int $teamId
     * @return array<string, mixed>|null
     */
    public function findByTeam(int $teamId): ?array
    {
        return $this->fetch(['entity_id = ?' => $teamId, 'entity_type = ?' => 1]);
    }

    /**
     * A node and everything below it.
     *
     * @param string $path
     * @return array<int, array<string, mixed>>
     */
    public function subtree(string $path): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from($this->table())
            ->where(
                $connection->quoteInto('path = ?', $path) . ' OR ' . $connection->quoteInto('path LIKE ?', $path . '/%')
            )
            ->order('path');

        return $connection->fetchAll($select);
    }

    /**
     * Has children.
     *
     * @param int $structureId
     * @return bool
     */
    public function hasChildren(int $structureId): bool
    {
        return $this->fetch(['parent_id = ?' => $structureId]) !== null;
    }

    /**
     * Adds a node below the given path.
     *
     * @param array $node Without path, which needs the new id.
     * @param string $parentPath
     * @return int
     */
    public function insert(array $node, string $parentPath): int
    {
        $connection = $this->resourceConnection->getConnection();
        $connection->insert($this->table(), $node + ['path' => '', 'position' => 0]);
        $id = (int) $connection->lastInsertId($this->table());
        $path = ltrim($parentPath . '/' . $id, '/');
        $connection->update($this->table(), ['path' => $path], ['structure_id = ?' => $id]);

        return $id;
    }

    /**
     * Puts a node, and everything under it, below another node.
     *
     * @param array $node
     * @param array $parent
     * @return void
     */
    public function move(array $node, array $parent): void
    {
        $connection = $this->resourceConnection->getConnection();
        $newPath = $parent['path'] . '/' . $node['structure_id'];
        $levels = (int) $parent['level'] + 1 - (int) $node['level'];
        $connection->beginTransaction();
        try {
            $connection->update($this->table(), [
                'path' => new \Zend_Db_Expr($connection->quoteInto(
                    'CONCAT(?, SUBSTRING(path, ' . (strlen((string) $node['path']) + 1) . '))',
                    $newPath
                )),
                'level' => new \Zend_Db_Expr('level + ' . $levels),
            ], $connection->quoteInto('path = ?', $node['path'])
                . ' OR ' . $connection->quoteInto('path LIKE ?', $node['path'] . '/%'));
            $connection->update(
                $this->table(),
                ['parent_id' => (int) $parent['structure_id']],
                ['structure_id = ?' => (int) $node['structure_id']]
            );
            $connection->commit();
        } catch (\Exception $exception) {
            $connection->rollBack();
            throw $exception;
        }
    }

    /**
     * Puts another customer on a node; the tree around it stays.
     *
     * @param int $structureId
     * @param int $customerId
     * @return void
     */
    public function setCustomer(int $structureId, int $customerId): void
    {
        $this->resourceConnection->getConnection()->update(
            $this->table(),
            ['entity_id' => $customerId],
            ['structure_id = ?' => $structureId]
        );
    }

    /**
     * Delete.
     *
     * @param int $structureId
     * @return void
     */
    public function delete(int $structureId): void
    {
        $this->resourceConnection->getConnection()->delete($this->table(), ['structure_id = ?' => $structureId]);
    }

    /**
     * First node matching the conditions.
     *
     * @param array $conditions
     * @return array|null
     */
    private function fetch(array $conditions): ?array
    {
        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()->from($this->table())->limit(1);
        foreach ($conditions as $condition => $value) {
            $select->where($condition, $value);
        }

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
        return $this->resourceConnection->getTableName('company_structure');
    }
}
