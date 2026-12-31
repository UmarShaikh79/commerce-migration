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
 * Open Source has no shared catalogs.
 */
class SharedCatalogModule implements CompatibilityModuleInterface
{
    /**
     * @return string
     */
    public function path(): string
    {
        return 'CommerceMigration/SharedCatalog';
    }

    /**
     * @param ConvertDatabase $database
     * @return string
     */
    public function reason(ConvertDatabase $database): string
    {
        $used = $database->countSharedCatalogUse();
        if ($used === 0) {
            return '';
        }

        return $used . ' shared catalog records and settings';
    }
}
