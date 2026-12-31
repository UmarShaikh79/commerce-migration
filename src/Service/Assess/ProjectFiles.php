<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Assess;

use CommerceMigration\Exception\AssessException;

/**
 * Read-only access to the files of a project. Links are never followed.
 */
class ProjectFiles
{
    private const MAX_BYTES = 2000000;

    /**
     * Relative paths of the files below a folder, sorted.
     *
     * @param string $root
     * @param string $folder
     * @return string[]
     */
    public function list(string $root, string $folder): array
    {
        $start = $root . '/' . $folder;
        if (is_link($start)) {
            return [];
        }

        if (!is_dir($start)) {
            return [];
        }

        $directory = new \RecursiveDirectoryIterator($start, \FilesystemIterator::SKIP_DOTS);
        $iterator = new \RecursiveIteratorIterator($directory);
        $paths = [];
        foreach ($iterator as $file) {
            if ($file->isLink()) {
                continue;
            }

            $paths[] = substr($file->getPathname(), strlen($root) + 1);
        }

        sort($paths);

        return $paths;
    }

    /**
     * @param string $root
     * @param string $path
     * @return string Empty for a missing, linked or very large file.
     */
    public function read(string $root, string $path): string
    {
        $file = $root . '/' . $path;
        if (is_link($file)) {
            return '';
        }

        if (!is_file($file)) {
            return '';
        }

        if (filesize($file) > self::MAX_BYTES) {
            return '';
        }

        return (string) file_get_contents($file);
    }

    /**
     * @param string $root
     * @param string $path
     * @return array<string, mixed>
     */
    public function readJson(string $root, string $path): array
    {
        $decoded = json_decode($this->read($root, $path), true);
        if (!is_array($decoded)) {
            throw new AssessException('Missing or invalid file: ' . $path);
        }

        return $decoded;
    }
}
