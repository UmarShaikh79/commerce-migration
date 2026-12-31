<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Service;

use CommerceMigration\CmsHierarchy\Data\Node;
use CommerceMigration\CmsHierarchy\Exception\NodeException;
use CommerceMigration\CmsHierarchy\Model\Config;
use CommerceMigration\CmsHierarchy\Model\ResourceModel\Nodes;
use Magento\Store\Model\StoreManagerInterface;

/**
 * A CMS page's places in the trees, as set on the page itself.
 */
class PageNodes
{
    /** @var Nodes */
    private Nodes $nodes;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /** @var TreeCache */
    private TreeCache $cache;

    /**
     * Constructor.
     *
     * @param Nodes $nodes
     * @param StoreManagerInterface $stores
     * @param TreeCache $cache
     */
    public function __construct(Nodes $nodes, StoreManagerInterface $stores, TreeCache $cache)
    {
        $this->nodes = $nodes;
        $this->stores = $stores;
        $this->cache = $cache;
    }

    /**
     * Puts the page under the ticked nodes and takes it out from under the others.
     *
     * @param int $pageId
     * @param string $identifier
     * @param int[] $storeIds Store views of the page, 0 for all.
     * @param array<int,int> $parents Ticked node id => sort order under it.
     * @return void
     * @throws NodeException
     */
    public function assign(int $pageId, string $identifier, array $storeIds, array $parents): void
    {
        $placed = [];
        $removed = [];
        foreach ($this->nodes->nodesOfPage($pageId) as $node) {
            if ($node->parentId === null) {
                continue;
            }

            $parent = $this->nodes->find($node->parentId);
            if (!isset($parents[$node->parentId])) {
                $removed[] = $node->id;
                continue;
            }

            if ($parent === null) {
                $removed[] = $node->id;
                continue;
            }

            if (!$this->covers($parent, $storeIds)) {
                $removed[] = $node->id;
                continue;
            }

            $placed[$node->parentId] = $node;
        }

        $this->nodes->delete($removed);
        foreach ($parents as $parentId => $sortOrder) {
            $parent = $this->nodes->find((int) $parentId);
            if ($parent === null) {
                continue;
            }

            if ($parent->level === 0) {
                continue;
            }

            if (!$this->covers($parent, $storeIds)) {
                continue;
            }

            if (isset($placed[$parentId])) {
                $this->nodes->update($placed[$parentId]->id, ['sort_order' => (int) $sortOrder]);
                continue;
            }

            $this->add($pageId, $identifier, $parent, (int) $sortOrder);
        }

        $this->cache->clean();
    }

    /**
     * Adds the page at the top of the trees of its store views.
     *
     * @param int $pageId
     * @param string $identifier
     * @param int[] $storeIds
     * @return void
     * @throws NodeException
     */
    public function addToTop(int $pageId, string $identifier, array $storeIds): void
    {
        $everywhere = in_array(0, $storeIds, true);
        foreach ($everywhere ? [0] : $storeIds as $storeId) {
            $scope = $everywhere ? Config::SCOPE_DEFAULT : Config::SCOPE_STORE;
            $this->add($pageId, $identifier, null, 0, $scope, $storeId);
        }

        $this->cache->clean();
    }

    /**
     * Takes the page off the top of every tree.
     *
     * @param int $pageId
     * @return void
     */
    public function removeFromTop(int $pageId): void
    {
        $top = array_filter($this->nodes->nodesOfPage($pageId), static fn (Node $node): bool => !$node->parentId);
        $this->nodes->delete(array_keys($top));
        $this->cache->clean();
    }

    /**
     * Moves the addresses along when the page gets another URL key.
     *
     * @param int $pageId
     * @param string $identifier
     * @return void
     */
    public function rename(int $pageId, string $identifier): void
    {
        foreach ($this->nodes->nodesOfPage($pageId) as $node) {
            $current = $this->nodes->find($node->id);
            if ($current === null) {
                continue;
            }

            $slash = strrpos($current->requestUrl, '/');
            $url = ($slash === false ? '' : substr($current->requestUrl, 0, $slash + 1)) . $identifier;
            $this->nodes->update($current->id, ['request_url' => $url]);
            foreach ($this->nodes->below($current->xpath) as $child) {
                $moved = $url . substr($child->requestUrl, strlen($current->requestUrl));
                $this->nodes->update($child->id, ['request_url' => $moved]);
            }
        }

        $this->cache->clean();
    }

    /**
     * Stores one new page node.
     *
     * @param int $pageId
     * @param string $identifier
     * @param Node|null $parent
     * @param int $sortOrder
     * @param string $scope Used at the top, else the parent's.
     * @param int $scopeId
     * @return void
     * @throws NodeException
     */
    private function add(
        int $pageId,
        string $identifier,
        ?Node $parent,
        int $sortOrder,
        string $scope = Config::SCOPE_DEFAULT,
        int $scopeId = 0
    ): void {
        $scope = $parent === null ? $scope : $parent->scope;
        $scopeId = $parent === null ? $scopeId : $parent->scopeId;
        $url = $parent === null ? $identifier : $parent->requestUrl . '/' . $identifier;
        foreach ($this->nodes->all() as $node) {
            if ($node->scope !== $scope) {
                continue;
            }

            if ($node->scopeId !== $scopeId) {
                continue;
            }

            if ($node->requestUrl !== $url) {
                continue;
            }

            if ($node->pageId === $pageId) {
                return;
            }

            throw new NodeException(__(
                'This page cannot be added, because a node or page with the same URL Key '
                . 'already exists in this tree part.'
            ));
        }

        $id = $this->nodes->insert([
            'parent_node_id' => $parent === null ? null : $parent->id,
            'page_id' => $pageId,
            'level' => $parent === null ? 1 : $parent->level + 1,
            'sort_order' => $sortOrder,
            'request_url' => $url,
            'scope' => $scope,
            'scope_id' => $scopeId,
        ]);
        $this->nodes->update($id, ['xpath' => $parent === null ? (string) $id : $parent->xpath . '/' . $id]);
    }

    /**
     * Whether the tree of a node is seen by one of the page's store views.
     *
     * @param Node $node
     * @param int[] $storeIds
     * @return bool
     */
    private function covers(Node $node, array $storeIds): bool
    {
        if ($node->scope === Config::SCOPE_DEFAULT) {
            return true;
        }

        if (in_array(0, $storeIds, true)) {
            return true;
        }

        foreach ($storeIds as $storeId) {
            $id = $node->scope === Config::SCOPE_STORE
                ? $storeId
                : (int) $this->stores->getStore($storeId)->getWebsiteId();
            if ($id === $node->scopeId) {
                return true;
            }
        }

        return false;
    }
}
