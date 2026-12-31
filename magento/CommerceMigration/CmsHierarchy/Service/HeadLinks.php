<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Service;

use CommerceMigration\CmsHierarchy\Data\Node;

/**
 * The related pages named in the head of a page, when the top of its tree asks for them.
 */
class HeadLinks
{
    /**
     * Addresses by relation.
     *
     * @param Node $current
     * @param array<int,Node> $tree
     * @return array<string, string>
     */
    public function links(Node $current, array $tree): array
    {
        $root = $tree[$current->getPathIds()[0] ?? 0] ?? null;
        if ($root === null) {
            return [];
        }

        $neighbours = array_filter($tree, static fn (Node $node): bool => $node->parentId === $current->parentId);
        usort($neighbours, static fn (Node $a, Node $b): int => [$a->sortOrder, $a->id] <=> [$b->sortOrder, $b->id]);

        $found = [];
        if ($root->getSetting('meta_cs_enabled')) {
            $found['chapter'] = $this->marked($current, $tree, 'meta_chapter');
            $found['section'] = $this->marked($current, $tree, 'meta_section');
        }

        if ($root->getSetting('meta_next_previous')) {
            $at = $current->sortOrder;
            $later = array_filter($neighbours, static fn (Node $node): bool => $node->sortOrder > $at);
            $earlier = array_filter($neighbours, static fn (Node $node): bool => $node->sortOrder < $at);
            $found['next'] = reset($later) ?: null;
            $found['prev'] = end($earlier) ?: null;
        }

        if ($root->getSetting('meta_first_last')) {
            $found['start'] = reset($neighbours) ?: null;
        }

        return array_map(static fn (Node $node): string => $node->requestUrl, array_filter($found));
    }

    /**
     * The node itself or the nearest one above that is marked as chapter or section.
     *
     * @param Node $current
     * @param array<int,Node> $tree
     * @param string $mark
     * @return Node|null
     */
    private function marked(Node $current, array $tree, string $mark): ?Node
    {
        foreach (array_reverse($current->getPathIds()) as $id) {
            if (!isset($tree[$id])) {
                continue;
            }

            if ($tree[$id]->getSetting($mark) !== 1) {
                continue;
            }

            return $tree[$id];
        }

        return null;
    }
}
