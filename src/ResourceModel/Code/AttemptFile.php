<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ResourceModel\Code;

use CommerceMigration\Exception\BoundaryException;

/**
 * The memory file: one JSON row per line, readable only by its owner.
 */
class AttemptFile
{
    /**
     * @return array<int, array<string, mixed>> Lines that cannot be read are skipped.
     */
    public function read(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }

        $rows = [];
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $row = json_decode($line, true);
            if (is_array($row)) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    /**
     * @param array<string, string> $row
     */
    public function append(string $path, array $row): void
    {
        if (is_link($path)) {
            throw new BoundaryException('The memory file must not be a link: ' . $path);
        }

        $this->prepare($path);
        file_put_contents($path, json_encode($row, JSON_INVALID_UTF8_SUBSTITUTE) . "\n", FILE_APPEND | LOCK_EX);
    }

    /**
     * The file is made and closed to others before the first line goes in.
     */
    private function prepare(string $path): void
    {
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0700, true);
        }

        if (!is_file($path)) {
            touch($path);
        }

        clearstatcache(true, $path);
        if (filesize($path) === 0) {
            chmod($path, 0600);
        }
    }
}
