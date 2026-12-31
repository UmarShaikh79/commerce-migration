<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Patch;

use CommerceMigration\Data\Finding;
use CommerceMigration\Exception\PatchException;

/**
 * Reads and replaces the finding's lines. Lines outside the range are never changed.
 */
class LineRange
{
    public function read(string $source, Finding $finding): string
    {
        $lines = $this->split($source, $finding);
        $length = $finding->getEndLine() - $finding->getStartLine() + 1;

        return implode("\n", array_slice($lines, $finding->getStartLine() - 1, $length));
    }

    public function replace(string $source, Finding $finding, string $newCode): string
    {
        $lines = $this->split($source, $finding);
        $length = $finding->getEndLine() - $finding->getStartLine() + 1;
        $replacement = $newCode === '' ? [] : explode("\n", rtrim($newCode, "\n"));
        array_splice($lines, $finding->getStartLine() - 1, $length, $replacement);

        return implode("\n", $lines);
    }

    /**
     * @return string[]
     */
    private function split(string $source, Finding $finding): array
    {
        $lines = explode("\n", $source);
        if ($finding->getStartLine() < 1) {
            throw new PatchException('Finding starts before the first line.');
        }

        if ($finding->getEndLine() < $finding->getStartLine()) {
            throw new PatchException('Finding ends before it starts.');
        }

        if ($finding->getEndLine() > count($lines)) {
            throw new PatchException('Finding is outside the file.');
        }

        return $lines;
    }
}
