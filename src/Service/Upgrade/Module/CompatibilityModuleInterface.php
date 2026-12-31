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
 * A module the tool carries. It goes into a project only when that project's data calls for it.
 */
interface CompatibilityModuleInterface
{
    /**
     * @return string Vendor/Module folder under magento/.
     */
    public function path(): string;

    /**
     * @param ConvertDatabase $database
     * @return string Why it is needed, or empty when it is not.
     */
    public function reason(ConvertDatabase $database): string;
}
