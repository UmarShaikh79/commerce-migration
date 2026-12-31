<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade;

/**
 * Picks out of a dry run everything that would throw data away.
 */
class DryRunReader
{
    /**
     * @param string $statements The dry run log.
     * @return string[] One line per table or column that would be dropped or emptied.
     */
    public function execute(string $statements): array
    {
        $found = [];
        $table = '';
        foreach (preg_split('/\R/', $statements) as $line) {
            if (preg_match('/(?:ALTER|CREATE) TABLE (?:IF NOT EXISTS )?`([^`]+)`/i', $line, $match) === 1) {
                $table = $match[1];
            }

            if (preg_match('/(?:DROP|TRUNCATE) TABLE (?:IF EXISTS )?`([^`]+)`/i', $line, $match) === 1) {
                $found[] = 'table ' . $match[1];
                continue;
            }

            preg_match_all('/DROP COLUMN `([^`]+)`/i', $line, $columns);
            foreach ($columns[1] as $column) {
                $found[] = 'column ' . $table . '.' . $column;
            }
        }

        return array_values(array_unique($found));
    }
}
