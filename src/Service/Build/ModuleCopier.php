<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Build;

use CommerceMigration\Data\Build\BuildResult;

/**
 * Copies Vendor/Module folders. Never overwrites a module that is already there, and leaves secrets behind.
 */
class ModuleCopier
{
    private const NEVER = '#(^|/)(env\.php|auth\.json|\.git|[^/]*\.(sql|sql\.gz|zip|tar|tgz|pem|key))($|/)#i';

    /**
     * @param string $from An app/code folder.
     * @return string[] Vendor/Module folders in it.
     */
    public function modules(string $from): array
    {
        return $this->folders($from, '*/*');
    }

    /**
     * @param string $from
     * @param string $depth For example one folder per area, vendor and theme.
     * @return string[] Folders at that depth, links left out.
     */
    public function folders(string $from, string $depth): array
    {
        $found = [];
        foreach (glob($from . '/' . $depth, GLOB_ONLYDIR) ?: [] as $folder) {
            if (!is_link($folder)) {
                $found[] = substr($folder, strlen($from) + 1);
            }
        }

        return $found;
    }

    /**
     * @param string $from An app/code folder.
     * @param string $to The app/code folder of the new project.
     * @param string[] $modules
     * @param BuildResult $result Receives what was left out.
     * @return string[] The modules copied now.
     */
    public function execute(string $from, string $to, array $modules, BuildResult $result): array
    {
        $copied = [];
        foreach ($modules as $module) {
            if (is_dir($to . '/' . $module)) {
                continue;
            }

            $this->copy($from . '/' . $module, $to . '/' . $module, $module, $result);
            $copied[] = $module;
        }

        return $copied;
    }

    private function copy(string $from, string $to, string $module, BuildResult $result): void
    {
        $directory = new \RecursiveDirectoryIterator($from, \FilesystemIterator::SKIP_DOTS);
        $files = new \RecursiveIteratorIterator($directory, \RecursiveIteratorIterator::SELF_FIRST);
        foreach ($files as $file) {
            $path = substr($file->getPathname(), strlen($from) + 1);
            if ($this->isLeftOut($file, $path)) {
                $result->setSkipped([...$result->getSkipped(), $module . '/' . $path]);
                continue;
            }

            if ($file->isDir()) {
                continue;
            }

            if (!is_dir(dirname($to . '/' . $path))) {
                mkdir(dirname($to . '/' . $path), 0755, true);
            }

            copy($file->getPathname(), $to . '/' . $path);
        }
    }

    private function isLeftOut(\SplFileInfo $file, string $path): bool
    {
        if ($file->isLink()) {
            return true;
        }

        return preg_match(self::NEVER, $path) === 1;
    }
}
