<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Mapper\Safety;

use CommerceMigration\Data\Safety\SettingEntry;

/**
 * Turns a configuration row into a setting entry.
 */
class SettingEntryMapper
{
    /**
     * @param array $row scope, scope_id, path, value and optionally locked.
     * @return SettingEntry
     */
    public function map(array $row): SettingEntry
    {
        $entry = new SettingEntry();
        $entry->setScope((string) $row['scope']);
        $entry->setScopeKey((string) $row['scope_id']);
        $entry->setPath((string) $row['path']);
        $entry->setValue($row['value'] === null ? null : (string) $row['value']);
        $entry->setLocked((bool) ($row['locked'] ?? false));

        return $entry;
    }
}
