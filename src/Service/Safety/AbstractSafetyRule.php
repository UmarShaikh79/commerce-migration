<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Safety;

use CommerceMigration\Data\Safety\SettingChange;
use CommerceMigration\Data\Safety\SettingEntry;

/**
 * What the rules share.
 */
abstract class AbstractSafetyRule implements SafetyRuleInterface
{
    public function leftAlone(array $entries): array
    {
        return [];
    }

    /**
     * Sets a path in every scope that has it, and in the default scope when nothing does.
     *
     * @param SettingEntry[] $entries
     * @param string $path
     * @param string $value
     * @return SettingChange[]
     */
    protected function force(array $entries, string $path, string $value): array
    {
        $changes = [];
        $hasDefault = false;
        foreach ($entries as $entry) {
            if ($entry->getPath() !== $path) {
                continue;
            }

            $hasDefault = $hasDefault || $entry->getScope() === 'default';
            if ($entry->getValue() !== $value) {
                $changes[] = $this->change($entry, $value);
            }
        }

        if ($hasDefault) {
            return $changes;
        }

        $missing = new SettingEntry();
        $missing->setScope('default')->setScopeKey('0')->setPath($path)->setValue(null)->setLocked(false);
        $changes[] = $this->change($missing, $value);

        return $changes;
    }

    /**
     * @param SettingEntry $entry
     * @param string $value
     * @return SettingChange
     */
    protected function change(SettingEntry $entry, string $value): SettingChange
    {
        $change = new SettingChange();
        $change->setEntry($entry)->setValue($value);

        return $change;
    }
}
