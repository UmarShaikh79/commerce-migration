<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Service;

use CommerceMigration\CmsHierarchy\Data\Menu;
use CommerceMigration\CmsHierarchy\Data\Node;

/**
 * The part of the tree a page shows as its menu, following the settings of the top of its tree.
 */
class MenuBuilder
{
    private const ORDERED_TYPES = ['1', 'A', 'a', 'I', 'i'];

    private const UNORDERED_TYPES = ['disc', 'circle', 'square'];

    /**
     * The menu, or null when the tree shows none here.
     *
     * @param Node $current
     * @param array<int,Node> $tree
     * @return Menu|null
     */
    public function build(Node $current, array $tree): ?Menu
    {
        $root = $this->root($current, $tree);
        if ($root === null) {
            return null;
        }

        $depth = $root->getSetting('menu_levels_down');
        $brief = (bool) $root->getSetting('menu_brief');
        $ordered = !isset($root->meta['menu_ordered']) || (bool) $root->meta['menu_ordered'];
        $listType = (string) ($root->meta['menu_list_type'] ?? '');
        $allowed = $ordered ? self::ORDERED_TYPES : self::UNORDERED_TYPES;

        return new Menu(
            $this->slice($current, $tree, $depth, $brief),
            $ordered,
            in_array($listType, $allowed, true) ? $listType : ''
        );
    }

    /**
     * The top of the node's tree, when its menu applies to the node.
     *
     * @param Node $current
     * @param array<int,Node> $tree
     * @return Node|null
     */
    private function root(Node $current, array $tree): ?Node
    {
        if ($current->getSetting('menu_excluded') === 1) {
            return null;
        }

        foreach (array_reverse($current->getAncestorIds()) as $id) {
            if (!isset($tree[$id])) {
                continue;
            }

            if ($tree[$id]->getSetting('menu_excluded') !== 1) {
                continue;
            }

            if ($tree[$id]->level > 1) {
                return null;
            }

            break;
        }

        $root = $tree[$current->getPathIds()[0] ?? 0] ?? null;

        return $root !== null && $root->getSetting('menu_visibility') === 1 ? $root : null;
    }

    /**
     * The nodes around the current one: the levels above it, and one level below.
     *
     * @param Node $current
     * @param array<int,Node> $tree
     * @param int $depth Deepest level to show, zero for all.
     * @param bool $brief Only the path and the children instead of all neighbours.
     * @return array<int, array<int, Node>>
     */
    private function slice(Node $current, array $tree, int $depth, bool $brief): array
    {
        if ($depth > 0) {
            if ($current->level > $depth) {
                return [];
            }
        }

        $listed = array_filter($tree, static function (Node $node): bool {
            return $node->isShown() && $node->getSetting('menu_excluded') === 0;
        });
        $children = $this->children($current, $listed, $depth);
        $path = $brief ? $current->getPathIds() : $current->getAncestorIds();

        $items = [];
        foreach ($listed as $node) {
            if ($this->isAround($node, $current, $path, $brief, $children === [])) {
                $items[(int) $node->parentId][$node->id] = $node;
            }
        }

        foreach ($children as $node) {
            $items[(int) $node->parentId][$node->id] = $node;
        }

        return $items;
    }

    /**
     * The nodes right below the current one.
     *
     * @param Node $current
     * @param array<int,Node> $listed
     * @param int $depth
     * @return array<int, Node>
     */
    private function children(Node $current, array $listed, int $depth): array
    {
        if ($depth > 0) {
            if ($depth <= $current->level) {
                return [];
            }
        }

        return array_filter($listed, static function (Node $node) use ($current): bool {
            return $node->parentId === $current->id;
        });
    }

    /**
     * Whether a node belongs to the levels above and beside the current one.
     *
     * @param Node $node
     * @param Node $current
     * @param int[] $path
     * @param bool $brief
     * @param bool $leaf
     * @return bool
     */
    private function isAround(Node $node, Node $current, array $path, bool $brief, bool $leaf): bool
    {
        if ($path === []) {
            return $node->parentId === null;
        }

        if (!$brief) {
            return $node->parentId === null || in_array($node->parentId, $path, true);
        }

        if (in_array($node->id, $path, true)) {
            return true;
        }

        return $leaf && $current->parentId !== null && $node->parentId === $current->parentId;
    }
}
