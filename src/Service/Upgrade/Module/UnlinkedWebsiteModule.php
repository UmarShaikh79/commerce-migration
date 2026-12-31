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
 * Open Source cannot price configurable products when a website has no stock. Older stores allowed it.
 */
class UnlinkedWebsiteModule implements CompatibilityModuleInterface
{
    /**
     * @return string
     */
    public function path(): string
    {
        return 'CommerceMigration/UnlinkedWebsite';
    }

    /**
     * @param ConvertDatabase $database
     * @return string
     */
    public function reason(ConvertDatabase $database): string
    {
        $websites = $database->websitesWithoutStock();
        if ($websites === []) {
            return '';
        }

        if (!$database->hasConfigurableProducts()) {
            return '';
        }

        return 'websites without a stock: ' . implode(', ', $websites);
    }
}
