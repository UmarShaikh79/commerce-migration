<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Service;

use CommerceMigration\CategoryPermissions\Model\CacheCleaner;
use CommerceMigration\CategoryPermissions\Model\Config as PermissionConfig;
use CommerceMigration\SharedCatalog\Model\Config;
use CommerceMigration\SharedCatalog\Model\ResourceModel\CategoryAccess;

/**
 * Keeps the category permissions in step with what each catalog group may open.
 */
class PermissionSync
{
    /** @var CategoryAccess */
    private CategoryAccess $access;

    /** @var Config */
    private Config $config;

    /** @var PermissionConfig */
    private PermissionConfig $permissions;

    /** @var CacheCleaner */
    private CacheCleaner $cache;

    /**
     * Constructor.
     *
     * @param CategoryAccess $access
     * @param Config $config
     * @param PermissionConfig $permissions
     * @param CacheCleaner $cache
     */
    public function __construct(
        CategoryAccess $access,
        Config $config,
        PermissionConfig $permissions,
        CacheCleaner $cache
    ) {
        $this->access = $access;
        $this->config = $config;
        $this->permissions = $permissions;
        $this->cache = $cache;
    }

    private const GRANTS = ['grant_catalog_product_price', 'grant_checkout_items'];

    /**
     * States a permission for these categories and groups and puts it into effect.
     *
     * @param int[] $categoryIds
     * @param int[] $groupIds
     * @param int $permission
     * @return void
     */
    public function state(array $categoryIds, array $groupIds, int $permission): void
    {
        foreach ($categoryIds as $categoryId) {
            foreach ($groupIds as $groupId) {
                $this->access->set($categoryId, $groupId, $permission);
            }
        }
        $this->publish($categoryIds, $groupIds);
    }

    /**
     * Writes the stated permissions into the category permissions, where the feature is on.
     *
     * @param int[] $categoryIds
     * @param int[] $groupIds
     * @return void
     */
    public function publish(array $categoryIds, array $groupIds): void
    {
        $websites = $this->config->websiteScopes();
        if ($websites === []) {
            return;
        }

        if ($categoryIds === []) {
            return;
        }
        foreach ($groupIds as $groupId) {
            $grants = $this->grants($groupId);
            foreach ($categoryIds as $categoryId) {
                $permission = $this->access->permission($categoryId, $groupId);
                if ($permission === null) {
                    continue;
                }
                $row = ['grant_catalog_category_view' => $permission] + $grants;
                $this->access->publish($categoryId, $groupId, $websites, $row);
            }
        }
        $this->cache->clean();
    }

    /**
     * Takes the category permissions of these groups out of effect.
     *
     * @param int[] $categoryIds
     * @param int[] $groupIds
     * @return void
     */
    public function withdraw(array $categoryIds, array $groupIds): void
    {
        foreach ($categoryIds as $categoryId) {
            foreach ($groupIds as $groupId) {
                $this->access->publish($categoryId, $groupId, [], []);
            }
        }
        $this->cache->clean();
    }

    /**
     * Prices and checkout follow the store's own category permission settings.
     *
     * @param int $groupId
     * @return array<string, int>
     */
    private function grants(int $groupId): array
    {
        $grants = [];
        foreach (self::GRANTS as $grant) {
            $grants[$grant] = $this->permissions->isGranted($grant, $groupId)
                ? CategoryAccess::ALLOW
                : CategoryAccess::DENY;
        }

        return $grants;
    }
}
