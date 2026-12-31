<?php
/**
 * @package CommerceMigration_Reminders
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Reminders\Model;

/**
 * Says whether what a customer left behind meets a condition tree.
 */
class ConditionMatcher
{
    /**
     * @param array $node A tree from Condition::read().
     * @param array $facts "cart" and "wishlist" of one customer, each null when there is none.
     * @return bool
     */
    public function matches(array $node, array $facts): bool
    {
        if ($node['type'] === 'Combine\\Root' || str_ends_with($node['type'], 'Subcombine')) {
            return $this->group($node, $facts);
        }

        $kind = str_starts_with($node['type'], 'Cart') ? Condition::CART : Condition::WISHLIST;
        $source = $facts[$kind] ?? null;
        if ($source === null) {
            return false;
        }

        switch ($node['type']) {
            case 'Cart':
            case 'Wishlist':
                return $this->compare($source['days'], $node['operator'], $node['value'])
                    && $this->group($node, $facts);
            case 'Cart\\Amount':
                $field = $node['attribute'] === 'grand_total' ? 'grand_total' : 'subtotal';

                return $this->compare($source[$field], $node['operator'], $node['value']);
            case 'Cart\\Itemsquantity':
                return $this->compare($source['items_count'], $node['operator'], $node['value']);
            case 'Cart\\Totalquantity':
                return $this->compare($source['items_qty'], $node['operator'], $node['value']);
            case 'Cart\\Couponcode':
                return ($source['coupon_code'] !== '') === (bool) (int) $node['value'];
            case 'Cart\\Virtual':
                return (int) $source['is_virtual'] === (int) $node['value'];
            case 'Cart\\Sku':
                return $this->any($source['skus'], $node);
            case 'Wishlist\\Quantity':
                return $this->compare($source['items_count'], $node['operator'], $node['value']);
            case 'Wishlist\\Sharing':
                return $source['shared'] === (bool) (int) $node['value'];
            default:
                return $this->any($source['store_ids'], $node);
        }
    }

    /**
     * A group asks that its parts are true, or false, together or any one of them.
     */
    private function group(array $node, array $facts): bool
    {
        if ($node['children'] === []) {
            return true;
        }

        $wanted = $node['type'] === 'Cart' || $node['type'] === 'Wishlist' ? true : (bool) (int) $node['value'];
        foreach ($node['children'] as $child) {
            $met = $this->matches($child, $facts) === $wanted;
            if ($met !== $node['all']) {
                return $met;
            }
        }

        return $node['all'];
    }

    private function any(array $values, array $node): bool
    {
        foreach ($values as $value) {
            if ($this->compare($value, $node['operator'], $node['value'])) {
                return true;
            }
        }

        return false;
    }

    private function compare($actual, string $operator, string $expected): bool
    {
        if ($operator === '{}' || $operator === '!{}') {
            $contains = $expected !== '' && stripos((string) $actual, $expected) !== false;

            return $operator === '{}' ? $contains : !$contains;
        }

        $order = is_numeric($actual) && is_numeric($expected)
            ? (float) $actual <=> (float) $expected
            : strcasecmp((string) $actual, $expected) <=> 0;

        switch ($operator) {
            case '==':
                return $order === 0;
            case '!=':
                return $order !== 0;
            case '>':
                return $order > 0;
            case '<':
                return $order < 0;
            case '>=':
                return $order >= 0;
            default:
                return $order <= 0;
        }
    }
}
