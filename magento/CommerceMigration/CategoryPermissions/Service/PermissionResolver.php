<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Service;

use CommerceMigration\CategoryPermissions\Data\Access;

/**
 * Commerce's rules for combining permission rows.
 *
 * A category takes its parent's value for whatever it does not state. Rows for all groups and rows for one group
 * are inherited separately, and the group's row replaces the general one as a whole.
 */
class PermissionResolver
{
    public const ALLOW = -1;
    public const DENY = -2;
    public const AS_PARENT = 0;

    private const VIEW = 'grant_catalog_category_view';
    private const PRICE = 'grant_catalog_product_price';
    private const CHECKOUT = 'grant_checkout_items';
    private const GRANTS = [self::VIEW, self::PRICE, self::CHECKOUT];

    /**
     * The values that apply to each category that has any, for one website and group.
     *
     * @param array<int,int[]> $paths Category id => ids from the top down to the category.
     * @param array<int,array<string,mixed>> $rows Rows of that website and group, general ones first.
     * @return array<int, array<string, int>> Category id => grant => value.
     */
    public function index(array $paths, array $rows): array
    {
        $own = $this->own($rows);
        uasort($paths, static fn (array $one, array $other) => count($one) <=> count($other));
        $inherited = [];
        foreach ($paths as $categoryId => $path) {
            $parent = $inherited[$path[count($path) - 2] ?? 0] ?? [];
            $entry = isset($own[$categoryId]) ? $this->inherit($own[$categoryId], $parent) : $parent;
            if ($entry !== []) {
                $inherited[$categoryId] = $entry;
            }
        }

        return array_map(fn (array $entry) => $this->implied($entry['group'] ?? $entry['all']), $inherited);
    }

    /**
     * What may be done in a category.
     *
     * @param array<string,int>|null $entry
     * @param Access $default The store's settings.
     * @return Access
     */
    public function category(?array $entry, Access $default): Access
    {
        $price = $this->allows($entry, self::PRICE, $default->canSeePrice());

        return new Access(
            $this->allows($entry, self::VIEW, $default->canView()),
            $price,
            $price && $this->allows($entry, self::CHECKOUT, $default->canBuy())
        );
    }

    /**
     * What may be done with a product: allowed when any of its categories with a rule allows it.
     *
     * @param array<int,array<string,int>> $entries Entries of the product's categories that have one.
     * @param Access $default The store's settings.
     * @return Access
     */
    public function product(array $entries, Access $default): Access
    {
        if ($entries === []) {
            return $this->category(null, $default);
        }

        $any = [self::VIEW => false, self::PRICE => false, self::CHECKOUT => false];
        $defaults = [
            self::VIEW => $default->canView(),
            self::PRICE => $default->canSeePrice(),
            self::CHECKOUT => $default->canBuy(),
        ];
        foreach ($entries as $entry) {
            foreach (self::GRANTS as $grant) {
                $any[$grant] = $any[$grant] || $this->allows($entry, $grant, $defaults[$grant]);
            }
        }

        $price = $any[self::VIEW] && $any[self::PRICE];

        return new Access($any[self::VIEW], $price, $price && $any[self::CHECKOUT]);
    }

    /**
     * The rows that state something, by category and whether they are for all groups.
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array<int, array<string, array<string, int>>>
     */
    private function own(array $rows): array
    {
        $own = [];
        foreach ($rows as $row) {
            $values = [];
            foreach (self::GRANTS as $grant) {
                $values[$grant] = (int) $row[$grant];
            }

            if (array_filter($values) === []) {
                continue;
            }

            $own[(int) $row['category_id']][$row['customer_group_id'] === null ? 'all' : 'group'] = $values;
        }

        return $own;
    }

    /**
     * A category's own rows completed from its parent.
     *
     * @param array<string,array<string,int>> $entry
     * @param array<string,array<string,int>> $parent
     * @return array<string, array<string, int>>
     */
    private function inherit(array $entry, array $parent): array
    {
        foreach ($entry as $key => $values) {
            foreach ($values as $grant => $value) {
                if ($value !== self::AS_PARENT) {
                    continue;
                }

                if (!isset($parent[$key])) {
                    continue;
                }

                $entry[$key][$grant] = $parent[$key][$grant];
            }
        }

        foreach ($parent as $key => $values) {
            if (isset($entry[$key])) {
                continue;
            }

            if (isset($entry['all'])) {
                continue;
            }

            $entry[$key] = $values;
        }

        return $entry;
    }

    /**
     * Denying browsing denies the price, and denying the price denies buying.
     *
     * @param array<string,int> $values
     * @return array<string, int>
     */
    private function implied(array $values): array
    {
        if ($values[self::VIEW] === self::DENY) {
            $values[self::PRICE] = self::DENY;
        }

        if ($values[self::PRICE] === self::DENY) {
            $values[self::CHECKOUT] = self::DENY;
        }

        return $values;
    }

    /**
     * One value, with the store setting where nothing is stated.
     *
     * @param array<string,int>|null $entry
     * @param string $grant
     * @param bool $default
     * @return bool
     */
    private function allows(?array $entry, string $grant, bool $default): bool
    {
        $value = $entry[$grant] ?? self::AS_PARENT;
        if ($value === self::AS_PARENT) {
            return $default;
        }

        return $value === self::ALLOW;
    }
}
