<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Service;

use CommerceMigration\TargetRules\Model\Config;

/**
 * Orders rule products, given as id => priority where a lower number goes first.
 */
class Rotation
{
    /**
     * The first products of the list in the order of the rotation mode.
     *
     * @param int[] $priorities
     * @param int $mode
     * @param int $limit
     * @return int[] id => priority
     */
    public function reorder(array $priorities, int $mode, int $limit): array
    {
        if ($limit <= 0) {
            return [];
        }

        if ($priorities === []) {
            return [];
        }

        if ($mode === Config::WEIGHTED_RANDOM) {
            $priorities = array_slice($this->weighted($priorities), 0, $limit, true);
        }

        if ($mode === Config::SHUFFLE) {
            $priorities = $this->shuffled($priorities);
        }

        if ($mode === Config::BY_PRIORITY) {
            ksort($priorities, SORT_NUMERIC);
        }

        return array_slice($this->grouped($priorities), 0, $limit, true);
    }

    /**
     * Lower priority numbers first, keeping the order inside each priority.
     *
     * @param int[] $priorities
     * @return int[]
     */
    private function grouped(array $priorities): array
    {
        $groups = [];
        foreach ($priorities as $id => $priority) {
            $groups[$priority][$id] = $priority;
        }

        ksort($groups, SORT_NUMERIC);
        $ordered = [];
        foreach ($groups as $group) {
            $ordered += $group;
        }

        return $ordered;
    }

    /**
     * The list in random order.
     *
     * @param int[] $priorities
     * @return int[]
     */
    private function shuffled(array $priorities): array
    {
        $ids = array_keys($priorities);
        shuffle($ids);
        $result = [];
        foreach ($ids as $id) {
            $result[$id] = $priorities[$id];
        }

        return $result;
    }

    /**
     * Random order in which a lower priority number is more likely to come early.
     *
     * @param int[] $priorities
     * @return int[]
     */
    private function weighted(array $priorities): array
    {
        $levels = array_values(array_unique($priorities));
        rsort($levels, SORT_NUMERIC);
        $weights = [];
        foreach ($levels as $index => $level) {
            $weights[$level] = log(2 * $index + 2);
        }

        $draws = [];
        foreach ($priorities as $id => $priority) {
            $draws[$id] = (random_int(1, 99) / 100) ** (1 / $weights[$priority]);
        }

        arsort($draws, SORT_NUMERIC);

        return array_replace($draws, $priorities);
    }
}
