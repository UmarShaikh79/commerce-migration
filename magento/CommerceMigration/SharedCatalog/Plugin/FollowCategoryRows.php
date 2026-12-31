<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Plugin;

use CommerceMigration\SharedCatalog\Model\Config;
use CommerceMigration\SharedCatalog\Model\ResourceModel\CategoryAccess;
use CommerceMigration\SharedCatalog\Service\CatalogFinder;
use CommerceMigration\SharedCatalog\Service\PermissionSync;
use CommerceMigration\CategoryPermissions\Service\CategoryRows;

/**
 * Permissions saved on a category become the catalogs' answer for that category.
 */
class FollowCategoryRows
{
    /** @var Config */
    private Config $config;

    /** @var CatalogFinder */
    private CatalogFinder $finder;

    /** @var CategoryAccess */
    private CategoryAccess $access;

    /** @var PermissionSync */
    private PermissionSync $sync;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param CatalogFinder $finder
     * @param CategoryAccess $access
     * @param PermissionSync $sync
     */
    public function __construct(
        Config $config,
        CatalogFinder $finder,
        CategoryAccess $access,
        PermissionSync $sync
    ) {
        $this->config = $config;
        $this->finder = $finder;
        $this->access = $access;
        $this->sync = $sync;
    }

    /**
     * Runs after save().
     *
     * @param CategoryRows $subject
     * @param mixed $result
     * @param int $categoryId
     * @return mixed
     */
    public function afterSave(CategoryRows $subject, $result, $categoryId)
    {
        if ($this->config->websiteScopes() === []) {
            return $result;
        }
        $groups = $this->finder->limitedGroups();
        foreach ($groups as $groupId) {
            $published = $this->access->published((int) $categoryId, $groupId);
            $this->access->set((int) $categoryId, $groupId, $published ?? CategoryAccess::DENY);
        }
        $this->sync->publish([(int) $categoryId], $groups);

        return $result;
    }
}
