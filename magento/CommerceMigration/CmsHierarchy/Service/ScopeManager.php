<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Service;

use CommerceMigration\CmsHierarchy\Data\Scope;
use CommerceMigration\CmsHierarchy\Model\ResourceModel\Nodes;

/**
 * Whole trees: copying one to other places, emptying, and going back to the parent's tree.
 */
class ScopeManager
{
    /** @var Nodes */
    private Nodes $nodes;

    /** @var ScopeTree */
    private ScopeTree $trees;

    /** @var TreeCache */
    private TreeCache $cache;

    /**
     * Constructor.
     *
     * @param Nodes $nodes
     * @param ScopeTree $trees
     * @param TreeCache $cache
     */
    public function __construct(Nodes $nodes, ScopeTree $trees, TreeCache $cache)
    {
        $this->nodes = $nodes;
        $this->trees = $trees;
        $this->cache = $cache;
    }

    /**
     * Replaces the trees of the targets with a copy of the tree the source shows.
     *
     * @param Scope $source
     * @param Scope[] $targets
     * @return void
     */
    public function copy(Scope $source, array $targets): void
    {
        $from = $this->trees->effective($source);
        $tree = $this->nodes->tree($from);
        $this->nodes->transaction(function () use ($from, $tree, $targets) {
            foreach ($targets as $target) {
                if ($target->type === $from->type) {
                    if ($target->id === $from->id) {
                        continue;
                    }
                }

                $this->write($tree, $target);
            }
        });
        $this->cache->clean();
    }

    /**
     * Empties the trees of the places. A website or store view stays with an empty tree of its own.
     *
     * @param Scope[] $scopes
     * @return void
     */
    public function delete(array $scopes): void
    {
        $this->nodes->transaction(function () use ($scopes) {
            foreach ($scopes as $scope) {
                $this->nodes->deleteTree($scope);
                $this->nodes->markOwnTree($scope);
            }
        });
        $this->cache->clean();
    }

    /**
     * Drops a place's own tree, so it shows its parent's again.
     *
     * @param Scope $scope
     * @return void
     */
    public function useParent(Scope $scope): void
    {
        if ($scope->isDefault()) {
            return;
        }

        $this->nodes->deleteTree($scope);
        $this->cache->clean();
    }

    /**
     * Writes a copy of a tree.
     *
     * @param array<int,\CommerceMigration\CmsHierarchy\Data\Node> $tree Parents before children.
     * @param Scope $target
     * @return void
     */
    private function write(array $tree, Scope $target): void
    {
        $this->nodes->deleteTree($target);
        $ids = [];
        $paths = [];
        foreach ($tree as $node) {
            $parentId = $ids[$node->parentId] ?? null;
            $row = [
                'parent_node_id' => $parentId,
                'page_id' => $node->pageId,
                'identifier' => $node->identifier,
                'label' => $node->label,
                'level' => $node->level,
                'sort_order' => $node->sortOrder,
                'request_url' => $node->requestUrl,
                'scope' => $target->type,
                'scope_id' => $target->id,
            ];
            $id = $this->nodes->insert($row);
            $ids[$node->id] = $id;
            $paths[$id] = $parentId === null ? (string) $id : $paths[$parentId] . '/' . $id;
            $this->nodes->update($id, ['xpath' => $paths[$id]]);

            $settings = array_filter($node->meta, static fn ($value): bool => $value !== null);
            if ($settings !== []) {
                $this->nodes->saveSettings($id, $settings);
            }
        }

        $this->nodes->markOwnTree($target);
    }
}
