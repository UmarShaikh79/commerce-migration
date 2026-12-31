<?php
/**
 * @package CommerceMigration_CategoryRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryRules\Model;

/**
 * The order of the products of a category.
 */
class Sorter
{
    public const ORDERS = [
        'name_asc' => 'Name A to Z',
        'name_desc' => 'Name Z to A',
        'sku_asc' => 'SKU',
        'price_asc' => 'Price, low first',
        'price_desc' => 'Price, high first',
        'newest' => 'Newest first',
        'oldest' => 'Oldest first',
        'stock_low' => 'Low stock first',
        'out_last' => 'Out of stock last',
    ];

    private const FIELDS = [
        'name_asc' => ['name', 1],
        'name_desc' => ['name', -1],
        'sku_asc' => ['sku', 1],
        'price_asc' => ['price', 1],
        'price_desc' => ['price', -1],
        'newest' => ['created_at', -1],
        'oldest' => ['created_at', 1],
        'stock_low' => ['qty', 1],
        'out_last' => ['in_stock', -1],
    ];

    /**
     * @param array $rows Products with id, position, name, sku, price, created_at, qty and in_stock.
     * @param string $order One of the keys of ORDERS.
     * @return int[] Product ids in their new order; products that compare the same keep theirs.
     */
    public function sort(array $rows, string $order): array
    {
        [$field, $direction] = self::FIELDS[$order] ?? ['position', 1];
        usort($rows, static function (array $left, array $right) use ($field, $direction): int {
            $numbers = is_numeric($left[$field]) && is_numeric($right[$field]);
            $result = $numbers
                ? (float) $left[$field] <=> (float) $right[$field]
                : strnatcasecmp((string) $left[$field], (string) $right[$field]);

            return ($result * $direction) ?: ((int) $left['position'] <=> (int) $right['position']);
        });

        return array_map('intval', array_column($rows, 'id'));
    }
}
