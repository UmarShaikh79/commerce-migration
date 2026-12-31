<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Patch;

use CommerceMigration\Data\Rule;
use CommerceMigration\Exception\BoundaryException;

/**
 * Decides whether a file may be touched by a rule.
 */
class PathGuard
{
    /**
     * Returns the real path of an allowed file, or throws.
     */
    public function resolve(string $root, string $relativePath, Rule $rule): string
    {
        if (!$this->isAllowed($relativePath, $rule->getAllowedPaths())) {
            throw new BoundaryException('Path is not allowed by rule ' . $rule->getId() . ': ' . $relativePath);
        }

        $realRoot = realpath($root);
        if ($realRoot === false) {
            throw new BoundaryException('Project root does not exist.');
        }

        $expected = $realRoot . '/' . $relativePath;
        if (realpath($expected) !== $expected) {
            throw new BoundaryException('File is missing or reached through a link: ' . $relativePath);
        }

        return $expected;
    }

    /**
     * @param string[] $patterns Patterns where ** crosses folders and * does not.
     */
    private function isAllowed(string $relativePath, array $patterns): bool
    {
        if (str_contains($relativePath, '..')) {
            return false;
        }

        foreach ($patterns as $pattern) {
            $regex = strtr(preg_quote($pattern, '#'), ['\*\*/' => '(?:.*/)?', '\*\*' => '.*', '\*' => '[^/]*']);
            if (preg_match('#^' . $regex . '$#D', $relativePath) === 1) {
                return true;
            }
        }

        return false;
    }
}
