<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Security;

use CommerceMigration\Data\Security\PatchResult;
use CommerceMigration\Exception\PatchException;

/**
 * Checks the security patch files a person supplies against the new store, and applies the missing ones.
 *
 * The files are used as published: nothing here writes or changes a patch.
 */
class PatchCheckService
{
    /**
     * @param string $target The new store's folder.
     * @param string $folder Folder with the published *.patch files.
     * @param bool $apply Apply what is missing.
     * @return PatchResult[] In the order of the file names.
     */
    public function execute(string $target, string $folder, bool $apply): array
    {
        $root = realpath($target);
        if ($root === false || !is_file($root . '/composer.json')) {
            throw new PatchException('Not a store folder: ' . $target);
        }

        $patches = glob(rtrim($folder, '/') . '/*.patch') ?: [];
        if ($patches === []) {
            // An empty folder proves nothing, so it must not pass.
            throw new PatchException('No *.patch files in ' . $folder);
        }

        sort($patches);
        $patches = array_map(static fn (string $patch): string => (string) realpath($patch), $patches);
        $files = [];
        foreach ($patches as $patch) {
            $files[$patch] = $this->files($patch);
        }

        $options = $this->skipped($root, $files);
        $states = $this->states($root, $files, $options);
        $results = [];
        foreach ($patches as $patch) {
            [$state, $reason] = $states[$patch];
            if ($apply && $state === PatchResult::MISSING) {
                [$state, $reason] = $this->apply($root, $patch, $options[$patch]);
            }

            $results[] = (new PatchResult())->setName(basename($patch))->setState($state)->setReason($reason);
        }

        return $results;
    }

    /**
     * Works out each patch on a copy of the files it touches.
     *
     * Published patches build on each other, so none can be judged alone: those already in the store are first
     * taken out, newest first, and then all are put back in order.
     *
     * @param string $root
     * @param array<string, string[]> $files Patch path to the files it changes.
     * @param array<string, string[]> $options Patch path to its git options.
     * @return array<string, string[]> Patch path to state and reason.
     */
    private function states(string $root, array $files, array $options): array
    {
        $copy = $this->copy($root, $files);
        try {
            $present = [];
            foreach (array_reverse(array_keys($files)) as $patch) {
                if ($this->git($copy, ['--reverse', ...$options[$patch], $patch]) === '') {
                    $present[$patch] = true;
                }
            }

            $states = [];
            foreach (array_keys($files) as $patch) {
                if ($this->allWithin($files[$patch], $this->absentPackages($root, $files[$patch]))) {
                    $states[$patch] = [PatchResult::NOT_INSTALLED, ''];
                    continue;
                }

                $error = $files[$patch] === [] ? 'no changes found in the file'
                    : $this->git($copy, [...$options[$patch], $patch]);
                $state = isset($present[$patch]) ? PatchResult::APPLIED : PatchResult::MISSING;
                $states[$patch] = $error === '' ? [$state, ''] : [PatchResult::DOES_NOT_FIT, $error];
            }

            return $states;
        } finally {
            $this->remove($copy);
        }
    }

    /**
     * @param string $root
     * @param string $patch
     * @param string[] $options
     * @return string[] State and reason.
     */
    private function apply(string $root, string $patch, array $options): array
    {
        $error = $this->git($root, [...$options, $patch]);

        return $error === '' ? [PatchResult::APPLIED, ''] : [PatchResult::MISSING, $error];
    }

    /**
     * Publishers ship one patch for several packages and expect the absent ones to be skipped.
     *
     * @param string $root
     * @param array<string, string[]> $files
     * @return array<string, string[]>
     */
    private function skipped(string $root, array $files): array
    {
        $options = [];
        foreach ($files as $patch => $changed) {
            $options[$patch] = array_map(
                static fn (string $package): string => '--exclude=' . $package . '/*',
                $this->absentPackages($root, $changed)
            );
        }

        return $options;
    }

    /**
     * @param string $root
     * @param array<string, string[]> $files
     * @return string A temporary folder holding the touched files.
     */
    private function copy(string $root, array $files): string
    {
        $copy = sys_get_temp_dir() . '/patch-check-' . bin2hex(random_bytes(8));
        mkdir($copy, 0700);
        foreach (array_unique(array_merge(...array_values($files))) as $file) {
            if (!is_file($root . '/' . $file)) {
                continue;
            }

            if (!is_dir(dirname($copy . '/' . $file))) {
                mkdir(dirname($copy . '/' . $file), 0700, true);
            }

            copy($root . '/' . $file, $copy . '/' . $file);
        }

        return $copy;
    }

    /**
     * @param string $folder
     */
    private function remove(string $folder): void
    {
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($folder);
    }

    /**
     * @param string $patch
     * @return string[] Paths the patch changes, inside the store.
     */
    private function files(string $patch): array
    {
        preg_match_all('#^(?:\+\+\+|---) [ab]/([^\t\r\n]+)#m', (string) file_get_contents($patch), $matches);
        $files = array_values(array_unique($matches[1]));
        foreach ($files as $file) {
            if (in_array('..', explode('/', $file), true)) {
                throw new PatchException(basename($patch) . ' reaches outside the store: ' . $file);
            }
        }

        return $files;
    }

    /**
     * @param string $root
     * @param string[] $files
     * @return string[] Package folders under vendor/ that the store does not have.
     */
    private function absentPackages(string $root, array $files): array
    {
        $absent = [];
        foreach ($files as $file) {
            $parts = explode('/', $file);
            if ($parts[0] !== 'vendor' || count($parts) < 4) {
                continue;
            }

            $package = implode('/', array_slice($parts, 0, 3));
            if (!is_dir($root . '/' . $package)) {
                $absent[$package] = $package;
            }
        }

        return array_values($absent);
    }

    /**
     * @param string[] $files
     * @param string[] $packages
     * @return bool
     */
    private function allWithin(array $files, array $packages): bool
    {
        foreach ($files as $file) {
            $inside = array_filter($packages, static fn (string $package): bool => str_starts_with($file, $package . '/'));
            if ($inside === []) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param string $root
     * @param string[] $options
     * @return string Empty on success, otherwise the first thing git objected to.
     */
    private function git(string $root, array $options): string
    {
        // Inside a larger repository git would skip the files and call that success.
        $environment = getenv();
        $environment['GIT_CEILING_DIRECTORIES'] = dirname((string) realpath($root));
        $streams = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process = proc_open(['git', 'apply', ...$options], $streams, $pipes, $root, $environment);
        if (!is_resource($process)) {
            throw new PatchException('git could not be started');
        }

        stream_get_contents($pipes[1]);
        $errors = (string) stream_get_contents($pipes[2]);
        if (proc_close($process) === 0) {
            return '';
        }

        preg_match('/^error: (.+)$/m', $errors, $first);

        return $first[1] ?? 'git refused the patch';
    }
}
