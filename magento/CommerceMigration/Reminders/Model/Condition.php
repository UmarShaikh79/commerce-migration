<?php
/**
 * @package CommerceMigration_Reminders
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Reminders\Model;

/**
 * Reads and writes reminder conditions in the stored Commerce format. A tree with any part we cannot run is not
 * run at all, so nobody gets an email they should not.
 */
class Condition
{
    public const CART = 'cart';

    public const WISHLIST = 'wishlist';

    private const PREFIX = 'Magento\\Reminder\\Model\\Rule\\Condition\\';

    private const OPERATORS = ['==', '!=', '>', '<', '>=', '<=', '{}', '!{}'];

    private const LEAVES = [
        'Cart\\Amount' => true,
        'Cart\\Couponcode' => true,
        'Cart\\Itemsquantity' => true,
        'Cart\\Totalquantity' => true,
        'Cart\\Virtual' => true,
        'Cart\\Sku' => true,
        'Cart\\Storeview' => true,
        'Wishlist\\Quantity' => true,
        'Wishlist\\Sharing' => true,
        'Wishlist\\Storeview' => true,
    ];

    private const GROUPS = ['Combine\\Root', 'Cart', 'Cart\\Subcombine', 'Wishlist', 'Wishlist\\Subcombine'];

    /**
     * @param string $serialized The stored condition.
     * @return array|null The tree, with short type names; null when a part of it cannot be run.
     */
    public function read(string $serialized): ?array
    {
        $tree = $this->node((array) json_decode($serialized, true));
        if ($tree === null || $tree['type'] !== 'Combine\\Root') {
            return null;
        }

        return $tree['children'] === [] ? null : $tree;
    }

    /**
     * @param string $kind What is watched.
     * @param int $days Days it was left alone.
     * @param array $leaves Further conditions, each as [type, operator, value, attribute].
     * @return string The condition as Commerce stores it.
     */
    public function write(string $kind, int $days, array $leaves = []): string
    {
        $children = [];
        foreach ($leaves as [$type, $operator, $value, $attribute]) {
            $children[] = [
                'type' => self::PREFIX . $type,
                'attribute' => $attribute,
                'operator' => $operator,
                'value' => $value,
            ];
        }

        return (string) json_encode([
            'type' => self::PREFIX . 'Combine\\Root',
            'aggregator' => 'all',
            'value' => '1',
            'conditions' => [[
                'type' => self::PREFIX . ($kind === self::CART ? 'Cart' : 'Wishlist'),
                'operator' => '>=',
                'value' => (string) $days,
                'aggregator' => 'all',
                'conditions' => $children,
            ]],
        ]);
    }

    /**
     * @param array $node A tree from read().
     * @return string The condition in words for the admin list.
     */
    public function describe(array $node): string
    {
        $words = [str_replace('\\', ' ', $node['type']), $node['attribute'], $node['operator'], $node['value']];
        $own = $node['type'] === 'Combine\\Root' ? '' : implode(' ', array_filter($words, 'strlen'));
        $parts = array_map([$this, 'describe'], $node['children']);
        $joined = implode($node['all'] ? ' and ' : ' or ', $parts);
        if ($own === '') {
            return $joined;
        }

        return $joined === '' ? $own : $own . ' (' . $joined . ')';
    }

    private function node(array $data): ?array
    {
        $type = str_replace(self::PREFIX, '', (string) ($data['type'] ?? ''));
        $isGroup = in_array($type, self::GROUPS, true);
        if (!$isGroup && !isset(self::LEAVES[$type])) {
            return null;
        }

        $node = [
            'type' => $type,
            'attribute' => (string) ($data['attribute'] ?? ''),
            'operator' => (string) ($data['operator'] ?? '') ?: '==',
            'value' => (string) ($data['value'] ?? ''),
            'all' => ($data['aggregator'] ?? 'all') === 'all',
            'children' => [],
        ];
        if ($type === 'Cart' || $type === 'Wishlist') {
            $node['operator'] = (string) ($data['operator'] ?? '') ?: '>=';
        }

        if (!in_array($node['operator'], self::OPERATORS, true)) {
            return null;
        }

        foreach ((array) ($data['conditions'] ?? []) as $child) {
            $read = $this->node((array) $child);
            if ($read === null) {
                return null;
            }

            $node['children'][] = $read;
        }

        return $node;
    }
}
