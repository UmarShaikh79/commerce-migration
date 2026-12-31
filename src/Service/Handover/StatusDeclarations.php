<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Handover;

/**
 * How store code declares a company status and tests it: with a constant, or with the plain value.
 */
class StatusDeclarations
{
    /**
     * @param string $path
     * @param string $line
     * @param int $status
     * @return bool Whether the line declares the status: a constant, or an option of a status list.
     */
    public function declares(string $path, string $line, int $status): bool
    {
        if ($this->constantName($line, $status) !== '') {
            return true;
        }

        if (stripos($path, 'status') === false) {
            return false;
        }

        return preg_match('/[\'"]value[\'"]\s*=>\s*[\'"]?' . $status . '\b/', $line) === 1;
    }

    public function constantName(string $line, int $status): string
    {
        preg_match('/\bconst\s+(\w*STATUS\w*)\s*=\s*[\'"]?' . $status . '[\'"]?\s*;/', $line, $match);

        return $match[1] ?? '';
    }

    /**
     * @param string[] $names Constants that stand for the status.
     * @return string The pattern of a line that uses it, or that tests a company status against a number.
     */
    public function usage(array $names): string
    {
        $patterns = ['(status\w*(\(\))?\s*(===?|!==?)\s*[\'"]?\d)', '(switch\s*\(.*status)'];
        if ($names !== []) {
            $patterns[] = '(::(' . implode('|', array_unique($names)) . ')\b)';
        }

        return '/' . implode('|', $patterns) . '/i';
    }
}
