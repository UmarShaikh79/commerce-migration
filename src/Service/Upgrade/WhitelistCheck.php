<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade;

/**
 * commerce.schema.whitelist: setup:upgrade drops what a whitelist lists and no module declares.
 */
class WhitelistCheck
{
    /**
     * @param string $projectDir
     * @param callable $exists Whether a table, or a column of it, is in the database: fn (table, column): bool.
     * @return string[] What the project's own whitelists would let setup:upgrade drop.
     */
    public function execute(string $projectDir, callable $exists): array
    {
        $declared = $this->declared($projectDir);
        $found = [];
        foreach (glob($projectDir . '/app/code/*/*/etc/db_schema_whitelist.json') ?: [] as $file) {
            foreach ((array) json_decode((string) file_get_contents($file), true) as $table => $parts) {
                if (!$exists($table, '')) {
                    continue;
                }

                if (!isset($declared[$table])) {
                    $found[] = 'table ' . $table;
                    continue;
                }

                foreach (array_keys((array) ($parts['column'] ?? [])) as $column) {
                    if (!isset($declared[$table][$column]) && $exists($table, $column)) {
                        $found[] = 'column ' . $table . '.' . $column;
                    }
                }
            }
        }

        return array_values(array_unique($found));
    }

    private function declared(string $projectDir): array
    {
        $files = array_merge(
            glob($projectDir . '/vendor/*/*/etc/db_schema.xml') ?: [],
            glob($projectDir . '/app/code/*/*/etc/db_schema.xml') ?: []
        );
        $declared = [];
        foreach ($files as $file) {
            $xml = simplexml_load_string((string) file_get_contents($file));
            foreach ($xml === false ? [] : $xml->table as $table) {
                if ((string) $table['disabled'] === 'true') {
                    continue;
                }

                $name = (string) $table['name'];
                $declared[$name] ??= [];
                foreach ($table->column as $column) {
                    if ((string) $column['disabled'] !== 'true') {
                        $declared[$name][(string) $column['name']] = true;
                    }
                }
            }
        }

        return $declared;
    }
}
