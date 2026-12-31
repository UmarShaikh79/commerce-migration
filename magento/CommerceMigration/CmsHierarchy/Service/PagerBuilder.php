<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Service;

use CommerceMigration\CmsHierarchy\Data\Node;
use CommerceMigration\CmsHierarchy\Data\Pager;

/**
 * Builds the page links from the settings of the nearest node above that sets them.
 */
class PagerBuilder
{
    private const ON = 1;

    private const OFF = 2;

    /**
     * The page links, or null when there are none to show.
     *
     * @param Node $current
     * @param array<int,Node> $tree
     * @return Pager|null
     */
    public function build(Node $current, array $tree): ?Pager
    {
        $settings = $this->settings($current, $tree);
        if ($settings === null) {
            return null;
        }

        $siblings = $this->siblings($current, $tree);
        $at = array_search($current->id, array_map(static fn (Node $node): int => $node->id, $siblings), true);
        if (count($siblings) <= 1) {
            return null;
        }

        if ($at === false) {
            return null;
        }

        $frame = abs($settings->getSetting('pager_frame'));
        $jump = abs($settings->getSetting('pager_jump'));
        [$start, $end] = $this->range($frame, (int) $at, count($siblings));

        $pager = new Pager();
        $pager->currentId = $current->id;
        $pager->previous = $siblings[$at - 1] ?? null;
        $pager->next = $siblings[$at + 1] ?? null;
        foreach ($siblings as $index => $node) {
            if ($index < $start) {
                continue;
            }

            if ($index >= $end) {
                continue;
            }

            $pager->numbers[$index + 1] = $node;
        }

        if ($jump === 0) {
            return $pager;
        }

        $count = count($siblings);
        $pager->first = $frame > 0 && $start > 0 ? $siblings[0] : null;
        $pager->last = $frame > 0 && $end < $count ? $siblings[$count - 1] : null;
        $pager->lastNumber = $count;
        $pager->previousJump = $start > 1 ? $siblings[$this->jumpBack($start, $jump)] : null;
        $pager->nextJump = $count - 1 > $end ? $siblings[$this->jumpForward($end, $count, $jump)] : null;

        return $pager;
    }

    /**
     * The nearest node above that switches page links on or off.
     *
     * @param Node $current
     * @param array<int,Node> $tree
     * @return Node|null The node when they are on.
     */
    private function settings(Node $current, array $tree): ?Node
    {
        foreach (array_reverse($current->getAncestorIds()) as $id) {
            $visibility = isset($tree[$id]) ? $tree[$id]->getSetting('pager_visibility') : 0;
            if (in_array($visibility, [self::ON, self::OFF], true)) {
                return $visibility === self::ON ? $tree[$id] : null;
            }
        }

        return null;
    }

    /**
     * The shown nodes under the same parent, in order.
     *
     * @param Node $current
     * @param array<int,Node> $tree
     * @return Node[]
     */
    private function siblings(Node $current, array $tree): array
    {
        $siblings = array_values(array_filter($tree, static function (Node $node) use ($current): bool {
            return $node->parentId === $current->parentId && $node->isShown();
        }));
        usort($siblings, static fn (Node $a, Node $b): int => [$a->sortOrder, $a->id] <=> [$b->sortOrder, $b->id]);

        return $siblings;
    }

    /**
     * The first and the last shown page of the frame.
     *
     * @param int $frame Zero shows all.
     * @param int $at
     * @param int $count
     * @return int[]
     */
    private function range(int $frame, int $at, int $count): array
    {
        if ($frame === 0) {
            return [0, $count];
        }

        $middle = (int) ceil($frame / 2);
        $start = $count >= $frame && $at < $middle ? 0 : $at - $middle + 1;
        if ($start !== 0) {
            if ($start + 1 + $frame > $count) {
                $start = $count - $frame;
            }
        }

        return [$start, $start + $frame];
    }

    /**
     * The page the dots before the frame lead to.
     *
     * @param int $start
     * @param int $jump
     * @return int
     */
    private function jumpBack(int $start, int $jump): int
    {
        return $start - 1 > $jump * 2 ? $start - $jump : (int) ceil(($start - 1) / 2);
    }

    /**
     * The page the dots after the frame lead to.
     *
     * @param int $end
     * @param int $count
     * @param int $jump
     * @return int
     */
    private function jumpForward(int $end, int $count, int $jump): int
    {
        $rest = $count - $end - 1;

        return $rest < $jump * 2 ? $end + (int) ceil($rest / 2) - 1 : $end + $jump - 1;
    }
}
