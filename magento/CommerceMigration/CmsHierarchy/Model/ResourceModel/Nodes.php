<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Model\ResourceModel;

use CommerceMigration\CmsHierarchy\Data\Node;
use CommerceMigration\CmsHierarchy\Data\Scope;
use CommerceMigration\CmsHierarchy\Mapper\NodeMapper;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;

/**
 * The stored trees. A row of level 0 only says that a website or store view has a tree of its own.
 */
class Nodes
{
    private const NODES = 'magento_versionscms_hierarchy_node';

    private const SETTINGS = 'magento_versionscms_hierarchy_metadata';

    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /** @var NodeMapper */
    private NodeMapper $mapper;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     * @param NodeMapper $mapper
     */
    public function __construct(ResourceConnection $resource, NodeMapper $mapper)
    {
        $this->resource = $resource;
        $this->mapper = $mapper;
    }

    /**
     * Every node of one tree, parents before their children.
     *
     * @param Scope $scope
     * @return array<int, Node> By node id.
     */
    public function tree(Scope $scope): array
    {
        $select = $this->select()
            ->where('n.scope = ?', $scope->type)
            ->where('n.scope_id = ?', $scope->id)
            ->where('n.level > 0')
            ->order(['n.level', 'n.sort_order', 'n.node_id']);

        return $this->nodes($select);
    }

    /**
     * One node of any tree.
     *
     * @param int $nodeId
     * @return Node|null
     */
    public function find(int $nodeId): ?Node
    {
        $nodes = $this->nodes($this->select()->where('n.node_id = ?', $nodeId));

        return $nodes[$nodeId] ?? null;
    }

    /**
     * Whether a website or store view has its own tree, even an empty one.
     *
     * @param Scope $scope
     * @return bool
     */
    public function hasOwnTree(Scope $scope): bool
    {
        $select = $this->db()->select()
            ->from($this->table(self::NODES), 'node_id')
            ->where('scope = ?', $scope->type)
            ->where('scope_id = ?', $scope->id)
            ->where('level = ?', 0)
            ->limit(1);

        return (bool) $this->db()->fetchOne($select);
    }

    /**
     * Whether the address is of a page that can only be opened through the tree.
     *
     * @param string $identifier
     * @param int $storeId
     * @return bool
     */
    public function isTreeOnlyPage(string $identifier, int $storeId): bool
    {
        $link = $this->db()->tableColumnExists($this->table('cms_page'), 'row_id') ? 'row_id' : 'page_id';
        $select = $this->db()->select()
            ->from(['p' => $this->table('cms_page')], 'website_root')
            ->join(['s' => $this->table('cms_page_store')], "s.$link = p.$link", [])
            ->where('p.identifier = ?', $identifier)
            ->where('p.is_active = ?', 1)
            ->where('s.store_id IN (?)', [0, $storeId])
            ->order('s.store_id DESC')
            ->limit(1);
        $root = $this->db()->fetchOne($select);

        return $root !== false && (int) $root !== 1;
    }

    /**
     * Stores a node and gives its id.
     *
     * @param array<string,mixed> $row
     * @return int
     */
    public function insert(array $row): int
    {
        $this->db()->insert($this->table(self::NODES), $row);

        return (int) $this->db()->lastInsertId($this->table(self::NODES));
    }

    /**
     * Changes a node.
     *
     * @param int $nodeId
     * @param array<string,mixed> $row
     * @return void
     */
    public function update(int $nodeId, array $row): void
    {
        $this->db()->update($this->table(self::NODES), $row, ['node_id = ?' => $nodeId]);
    }

    /**
     * Stores the settings of a node.
     *
     * @param int $nodeId
     * @param array<string,mixed> $settings
     * @return void
     */
    public function saveSettings(int $nodeId, array $settings): void
    {
        $row = ['node_id' => $nodeId] + $settings;
        $this->db()->insertOnDuplicate($this->table(self::SETTINGS), $row, array_keys($row));
    }

    /**
     * Frees the addresses of nodes while a tree is being rearranged.
     *
     * @param int[] $nodeIds
     * @return void
     */
    public function releaseAddresses(array $nodeIds): void
    {
        if ($nodeIds === []) {
            return;
        }

        $this->db()->update($this->table(self::NODES), ['request_url' => null], ['node_id IN (?)' => $nodeIds]);
    }

    /**
     * Removes nodes, with everything below them.
     *
     * @param int[] $nodeIds
     * @return void
     */
    public function delete(array $nodeIds): void
    {
        if ($nodeIds === []) {
            return;
        }

        $this->db()->delete($this->table(self::NODES), ['node_id IN (?)' => $nodeIds]);
    }

    /**
     * Removes the whole tree of a place.
     *
     * @param Scope $scope
     * @return void
     */
    public function deleteTree(Scope $scope): void
    {
        $this->db()->delete($this->table(self::NODES), ['scope = ?' => $scope->type, 'scope_id = ?' => $scope->id]);
    }

    /**
     * Notes that a website or store view has a tree of its own.
     *
     * @param Scope $scope
     * @return void
     */
    public function markOwnTree(Scope $scope): void
    {
        if ($scope->isDefault()) {
            return;
        }

        if ($this->hasOwnTree($scope)) {
            return;
        }

        $this->insert(['sort_order' => 0, 'level' => 0, 'scope' => $scope->type, 'scope_id' => $scope->id]);
    }

    /**
     * Every node that shows the page, in any tree.
     *
     * @param int $pageId
     * @return array<int, Node>
     */
    public function nodesOfPage(int $pageId): array
    {
        return $this->nodes($this->select()->where('n.page_id = ?', $pageId)->order('n.node_id'));
    }

    /**
     * Every node below the given path.
     *
     * @param string $xpath
     * @return array<int, Node>
     */
    public function below(string $xpath): array
    {
        $select = $this->select()->where('n.xpath LIKE ?', $xpath . '/%')->order(['n.level', 'n.node_id']);

        return $this->nodes($select);
    }

    /**
     * Every node of every tree, for lists in the admin.
     *
     * @return array<int, Node>
     */
    public function all(): array
    {
        $select = $this->select()
            ->where('n.level > 0')
            ->order(['n.scope', 'n.scope_id', 'n.level', 'n.sort_order', 'n.node_id']);

        return $this->nodes($select);
    }

    /**
     * Every CMS page.
     *
     * @return array<int, array{title: string, identifier: string}> By page id.
     */
    public function pages(): array
    {
        $select = $this->db()->select()
            ->from($this->table('cms_page'), ['page_id', 'title', 'identifier'])
            ->order(['title', 'page_id']);

        return $this->db()->fetchAssoc($select);
    }

    /**
     * Runs a change as a whole or not at all.
     *
     * @param callable $change
     * @return void
     * @throws \Throwable
     */
    public function transaction(callable $change): void
    {
        $this->db()->beginTransaction();
        try {
            $change();
            $this->db()->commit();
        } catch (\Throwable $exception) {
            $this->db()->rollBack();
            throw $exception;
        }
    }

    /**
     * Nodes with their page and settings.
     *
     * @return Select
     */
    private function select(): Select
    {
        return $this->db()->select()
            ->from(['n' => $this->table(self::NODES)])
            ->joinLeft(
                ['p' => $this->table('cms_page')],
                'p.page_id = n.page_id',
                ['page_title' => 'title', 'page_identifier' => 'identifier', 'page_active' => 'is_active']
            )
            ->joinLeft(['m' => $this->table(self::SETTINGS)], 'm.node_id = n.node_id', NodeMapper::SETTINGS);
    }

    /**
     * Rows as nodes.
     *
     * @param Select $select
     * @return array<int, Node>
     */
    private function nodes(Select $select): array
    {
        $nodes = [];
        foreach ($this->db()->fetchAll($select) as $row) {
            $nodes[(int) $row['node_id']] = $this->mapper->map($row);
        }

        return $nodes;
    }

    /**
     * The database.
     *
     * @return AdapterInterface
     */
    private function db(): AdapterInterface
    {
        return $this->resource->getConnection();
    }

    /**
     * A table name with the shop's prefix.
     *
     * @param string $name
     * @return string
     */
    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }
}
