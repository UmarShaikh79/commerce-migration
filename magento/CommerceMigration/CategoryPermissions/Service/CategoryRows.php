<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Service;

use CommerceMigration\CategoryPermissions\Model\CacheCleaner;
use CommerceMigration\CategoryPermissions\Model\ResourceModel\Permissions;
use Magento\Framework\Exception\LocalizedException;

/**
 * Saves the permission rows sent with a category.
 */
class CategoryRows
{
    private const ALL = -1;
    private const GRANTS = ['grant_catalog_category_view', 'grant_catalog_product_price', 'grant_checkout_items'];

    /** @var Permissions */
    private Permissions $permissions;

    /** @var CacheCleaner */
    private CacheCleaner $cache;

    /**
     * Constructor.
     *
     * @param Permissions $permissions
     * @param CacheCleaner $cache
     */
    public function __construct(
        Permissions $permissions,
        CacheCleaner $cache
    ) {
        $this->permissions = $permissions;
        $this->cache = $cache;
    }

    /**
     * Puts the sent rows in place of the category's rows.
     *
     * @param int $categoryId
     * @param array<int,array<string,mixed>> $sent
     * @return void
     * @throws LocalizedException
     */
    public function save(int $categoryId, array $sent): void
    {
        $rows = [];
        foreach ($sent as $one) {
            $row = $this->row((array) $one);
            $scope = $row['website_id'] . '/' . $row['customer_group_id'];
            if (isset($rows[$scope])) {
                throw new LocalizedException(__('You already have a permission with this scope.'));
            }

            $rows[$scope] = $row;
        }

        $this->permissions->replaceCategory($categoryId, array_values($rows));
        $this->cache->clean();
    }

    /**
     * One sent row as it is stored.
     *
     * @param array<string,mixed> $sent
     * @return array<string, int|null>
     */
    private function row(array $sent): array
    {
        $row = [];
        foreach (['website_id', 'customer_group_id'] as $column) {
            $value = $sent[$column] ?? self::ALL;
            $row[$column] = (string) $value === '' || (int) $value === self::ALL ? null : (int) $value;
        }

        foreach (self::GRANTS as $grant) {
            $value = (int) ($sent[$grant] ?? 0);
            $row[$grant] = in_array($value, [0, -1, -2], true) ? $value : 0;
        }

        return $row;
    }
}
