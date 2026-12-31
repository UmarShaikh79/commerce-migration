<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Copy;

/**
 * The two changes a copy makes to a dump, one line at a time. Data lines are never touched.
 */
class DumpFilter
{
    /** @var string */
    private string $table = '';

    /**
     * @param string $line
     * @param string[] $accepted Keys to create as non-unique, as table.index.
     * @return string
     */
    public function filter(string $line, array $accepted): string
    {
        if (str_starts_with($line, 'CREATE TABLE `')) {
            $this->table = explode('`', $line)[1];
        }

        if (str_starts_with($line, '  UNIQUE KEY `')) {
            return $this->relaxed($line, $accepted);
        }

        // A definer names a user that may not exist where the copy lives.
        if (str_starts_with($line, '/*!') || str_starts_with($line, 'CREATE ')) {
            return (string) preg_replace('/DEFINER *= *`[^`]*`@`[^`]*`/', '', $line);
        }

        return $line;
    }

    private function relaxed(string $line, array $accepted): string
    {
        $index = explode('`', $line)[1];
        if (!in_array($this->table . '.' . $index, $accepted, true)) {
            return $line;
        }

        return '  KEY ' . substr($line, strlen('  UNIQUE KEY '));
    }
}
