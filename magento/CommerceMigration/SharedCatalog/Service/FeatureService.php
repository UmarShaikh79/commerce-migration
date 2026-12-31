<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Service;

use CommerceMigration\SharedCatalog\Model\Config;
use CommerceMigration\SharedCatalog\Model\ResourceModel\CategoryAccess;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * What follows from switching shared catalogs on or off.
 */
class FeatureService
{
    /** @var Config */
    private Config $config;

    /** @var CatalogFinder */
    private CatalogFinder $finder;

    /** @var CategoryAccess */
    private CategoryAccess $access;

    /** @var PermissionSync */
    private PermissionSync $sync;

    /** @var WriterInterface */
    private WriterInterface $writer;

    /** @var ReinitableConfigInterface */
    private ReinitableConfigInterface $settings;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param CatalogFinder $finder
     * @param CategoryAccess $access
     * @param PermissionSync $sync
     * @param WriterInterface $writer
     * @param ReinitableConfigInterface $settings
     */
    public function __construct(
        Config $config,
        CatalogFinder $finder,
        CategoryAccess $access,
        PermissionSync $sync,
        WriterInterface $writer,
        ReinitableConfigInterface $settings
    ) {
        $this->config = $config;
        $this->finder = $finder;
        $this->access = $access;
        $this->sync = $sync;
        $this->writer = $writer;
        $this->settings = $settings;
    }

    private const PERMISSIONS = 'catalog/magento_catalogpermissions/';
    private const GRANTS = ['grant_catalog_category_view', 'grant_catalog_product_price', 'grant_checkout_items'];

    /**
     * Switches the category permissions of the catalogs on or off.
     *
     * On: category permissions are switched on and every category a catalog group has no answer for is
     * closed to it. Off: the permissions the catalogs wrote are removed.
     *
     * @return void
     */
    public function apply(): void
    {
        $this->settings->reinit();
        $categories = $this->access->categoryIds(null);
        $groups = $this->finder->limitedGroups();
        $websites = $this->config->websiteScopes();
        if ($websites === []) {
            $this->sync->withdraw($categories, $groups);

            return;
        }
        $this->switchPermissionsOn($websites);
        foreach ($categories as $categoryId) {
            foreach ($groups as $groupId) {
                if ($this->access->permission($categoryId, $groupId) === null) {
                    $this->access->set($categoryId, $groupId, CategoryAccess::DENY);
                }
            }
        }
        $this->sync->publish($categories, $groups);
    }

    /**
     * Switch permissions on.
     *
     * @param array<int,int|null> $websites
     * @return void
     */
    private function switchPermissionsOn(array $websites): void
    {
        $this->writer->save(self::PERMISSIONS . 'enabled', 1);
        foreach (self::GRANTS as $grant) {
            $this->writer->save(self::PERMISSIONS . $grant, 1);
            foreach (array_filter($websites) as $websiteId) {
                $this->writer->save(self::PERMISSIONS . $grant, 1, ScopeInterface::SCOPE_WEBSITES, $websiteId);
            }
        }
        $this->settings->reinit();
    }
}
