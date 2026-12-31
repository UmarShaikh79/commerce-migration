<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Code;

use CommerceMigration\Exception\PatchException;

/**
 * Writes a change as a patch that "git apply" accepts.
 */
class DiffWriter
{
    /**
     * @param string $file Path inside the project.
     * @param string $before
     * @param string $after
     * @param string $patchDir
     * @return void
     */
    public function execute(string $file, string $before, string $after, string $patchDir): void
    {
        $work = sys_get_temp_dir() . '/migration-diff-' . bin2hex(random_bytes(6));
        $this->put($work . '/a/' . $file, $before);
        $this->put($work . '/b/' . $file, $after);

        $command = ['git', 'diff', '--no-index', '--no-prefix', '--no-color', 'a/' . $file, 'b/' . $file];
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $work);
        $diff = (string) stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);
        proc_close($process);
        $this->remove($work);

        if ($diff === '') {
            throw new PatchException('No difference could be written for ' . $file);
        }

        if (!is_dir($patchDir)) {
            mkdir($patchDir, 0700, true);
        }

        file_put_contents($patchDir . '/' . str_replace('/', '_', $file) . '.patch', $diff);
    }

    private function put(string $path, string $content): void
    {
        mkdir(dirname($path), 0700, true);
        file_put_contents($path, $content);
    }

    private function remove(string $folder): void
    {
        $directory = new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS);
        $iterator = new \RecursiveIteratorIterator($directory, \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($iterator as $entry) {
            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }

        rmdir($folder);
    }
}
