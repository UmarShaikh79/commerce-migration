<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade\Module;

use CommerceMigration\ResourceModel\Convert\ConvertDatabase;

/**
 * Open Source shows every category to everyone.
 */
class CategoryPermissionsModule implements CompatibilityModuleInterface
{
    /**
     * @return string
     */
    public function path(): string
    {
        return 'CommerceMigration/CategoryPermissions';
    }

    /**
     * @param ConvertDatabase $database
     * @return string
     */
    public function reason(ConvertDatabase $database): string
    {
        $used = $database->countCategoryPermissionUse();
        if ($used > 0) {
            return $used . ' category permission rows and settings';
        }

        return $database->countSharedCatalogUse() > 0 ? 'shared catalogs, which open categories to companies' : '';
    }
}
