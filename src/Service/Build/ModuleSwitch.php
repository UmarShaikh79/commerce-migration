<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Build;

use CommerceMigration\Data\Build\CompileError;

/**
 * Switches off the module an unfixable error comes from, so that the rest can go on. It writes config.php itself:
 * bin/magento may not even start while that module is on. Magento's own modules are never switched off.
 */
class ModuleSwitch
{
    private const CONFIG = '/app/etc/config.php';

    /** Kept in the new project, so that a later run does not find the same modules out again. */
    public const MEMORY = 'app/etc/build-switched-off.json';

    public function __construct(private readonly ModuleNames $names)
    {
    }

    /**
     * @param string $project
     * @param CompileError $error
     * @return string[] The modules the error points to, none when it points to no module that may be switched off.
     */
    public function find(string $project, CompileError $error): array
    {
        $blocked = [];
        // Magento refuses to enable a module whose dependency is off.
        preg_match_all('#Cannot enable (\\w+) because it depends on disabled#', $error->getMessage(), $matches);
        foreach ($matches[1] as $name) {
            $blocked[] = $name;
        }

        if ($blocked === []) {
            $blocked[] = $error->getFile() === ''
                ? $this->ofClass($project, $error->getMessage())
                : $this->ofFile($project, $error->getFile());
        }

        return array_values(array_filter($blocked, static function (string $name): bool {
            return $name !== '' && !str_starts_with($name, 'Magento_');
        }));
    }

    /**
     * @param string $project
     * @param string $module
     * @return bool False when it was off already.
     */
    public function switchOff(string $project, string $module): bool
    {
        $file = $project . self::CONFIG;
        $config = (string) file_get_contents($file);
        $entry = "#(['\"]" . preg_quote($module, '#') . "['\"]\\s*=>\\s*)(\\d)#";
        if (preg_match($entry, $config, $match) === 1) {
            if ($match[2] === '0') {
                return false;
            }

            file_put_contents($file, preg_replace($entry, '${1}0', $config));

            return true;
        }

        $list = "#(['\"]modules['\"]\\s*=>\\s*(?:\\[|array\\s*\\())#";
        $changed = preg_replace($list, "\\1\n        '" . $module . "' => 0,", $config, 1, $count);
        if ($count !== 1) {
            return false;
        }

        file_put_contents($file, $changed);

        return true;
    }

    /**
     * @param string $project
     * @return array<string, string> Module name to why an earlier run switched it off.
     */
    public function remembered(string $project): array
    {
        $file = $project . '/' . self::MEMORY;
        $modules = is_file($file) ? json_decode((string) file_get_contents($file), true) : [];

        return is_array($modules) ? $modules : [];
    }

    /**
     * @param string $project
     * @param string $module
     * @param string $why
     * @return void
     */
    public function remember(string $project, string $module, string $why): void
    {
        $modules = [$module => $why] + $this->remembered($project);
        ksort($modules);
        file_put_contents(
            $project . '/' . self::MEMORY,
            json_encode($modules, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) . "\n"
        );
    }

    /**
     * Code made for the old set of modules would be loaded again otherwise.
     *
     * @param string $project
     * @return void
     */
    public function forgetGenerated(string $project): void
    {
        foreach (['generated/code', 'generated/metadata', 'var/cache'] as $folder) {
            $path = $project . '/' . $folder;
            if (!is_dir($path)) {
                continue;
            }

            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($files as $file) {
                $file->isDir() && !$file->isLink() ? rmdir($file->getPathname()) : unlink($file->getPathname());
            }
        }
    }

    private function ofFile(string $project, string $file): string
    {
        $folder = dirname($file);
        while ($folder !== '.' && $folder !== '') {
            $name = $this->names->name($project . '/' . $folder);
            if ($name !== '') {
                return $name;
            }

            $folder = dirname($folder);
        }

        return '';
    }

    /**
     * An error with no file often names a class of a module of the store.
     */
    private function ofClass(string $project, string $message): string
    {
        preg_match_all('#\\\\?\\b([A-Z]\\w+)\\\\([A-Z]\\w+)\\\\[\\w\\\\]+#', $message, $classes, PREG_SET_ORDER);
        foreach ($classes as $class) {
            $name = $this->names->name($project . '/app/code/' . $class[1] . '/' . $class[2]);
            if ($name !== '') {
                return $name;
            }
        }

        return '';
    }
}
