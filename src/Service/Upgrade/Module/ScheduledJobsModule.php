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
 * Open Source has no scheduled import and export.
 */
class ScheduledJobsModule implements CompatibilityModuleInterface
{
    /**
     * @return string
     */
    public function path(): string
    {
        return 'CommerceMigration/ScheduledJobs';
    }

    /**
     * @param ConvertDatabase $database
     * @return string
     */
    public function reason(ConvertDatabase $database): string
    {
        $used = $database->countScheduledJobUse();
        if ($used === 0) {
            return '';
        }

        return $used . ' scheduled jobs';
    }
}
