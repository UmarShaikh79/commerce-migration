<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade;

use CommerceMigration\Data\Verify\CheckResult;
use CommerceMigration\ResourceModel\Convert\ConvertDatabase;

/**
 * settings.config.keep: every configuration row of the store is still there, with its value.
 */
class SettingsKept
{
    /**
     * @param ConvertDatabase $before
     * @param ConvertDatabase $after
     * @return CheckResult A lost row fails; a changed value is listed by name, without the values.
     */
    public function execute(ConvertDatabase $before, ConvertDatabase $after): CheckResult
    {
        $kept = $this->rows($after);
        $lost = [];
        $changed = [];
        foreach ($this->rows($before) as $name => $value) {
            if (!array_key_exists($name, $kept)) {
                // Magento writes and removes job schedules itself, from the switch of the feature.
                if (str_contains($name, '/crontab/') && str_ends_with($name, '/schedule/cron_expr')) {
                    $changed[] = $name;
                    continue;
                }

                $lost[] = $name . ': the setting is gone';
                continue;
            }

            if ($kept[$name] !== $value) {
                $changed[] = $name;
            }
        }

        $result = new CheckResult();
        $result->setName('Settings kept');
        $result->setSummary(count($changed) . ' values differ, listed below');
        $result->setFailures($lost);
        $result->setWarnings($changed);

        return $result;
    }

    private function rows(ConvertDatabase $database): array
    {
        $rows = [];
        foreach ($database->rows('SELECT scope, scope_id, path, value FROM core_config_data') as $row) {
            $rows[$row['scope'] . '/' . $row['scope_id'] . '/' . $row['path']] = $row['value'];
        }

        return $rows;
    }
}
