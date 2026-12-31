<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Build;

/**
 * Reads the name a module gives itself, and which modules a project has or switches off.
 */
class ModuleNames
{
    /**
     * @param string $moduleDir
     * @return string The name in etc/module.xml, or nothing.
     */
    public function name(string $moduleDir): string
    {
        $file = $moduleDir . '/etc/module.xml';
        if (!is_file($file)) {
            return '';
        }

        preg_match('#<module\s+name="([A-Za-z0-9_]+)"#', (string) file_get_contents($file), $match);

        return $match[1] ?? '';
    }

    /**
     * @param string $project
     * @return string[] Modules that app/etc/config.php switches off.
     */
    public function disabled(string $project): array
    {
        $file = $project . '/app/etc/config.php';
        if (!is_file($file)) {
            return [];
        }

        $config = require $file;

        return array_keys(array_filter((array) ($config['modules'] ?? []), static fn ($state): bool => !$state));
    }

    /**
     * @param string $project
     * @return string[] Modules the project has in vendor, installed by Composer.
     */
    public function packaged(string $project): array
    {
        $files = [
            ...(glob($project . '/vendor/*/*/etc/module.xml') ?: []),
            ...(glob($project . '/vendor/*/*/src/etc/module.xml') ?: []),
            ...(glob($project . '/vendor/*/*/src/*/etc/module.xml') ?: []),
        ];

        return array_map(fn (string $file): string => $this->name(dirname($file, 2)), $files);
    }

    /**
     * @param string $project
     * @return string[] Modules that app/etc/config.php switches on.
     */
    public function enabled(string $project): array
    {
        $file = $project . '/app/etc/config.php';
        if (!is_file($file)) {
            return [];
        }

        $config = require $file;

        return array_keys(array_filter((array) ($config['modules'] ?? [])));
    }

    /**
     * @param string $project
     * @return string[] Names after Magento_ of the modules installed in vendor.
     */
    public function installed(string $project): array
    {
        $names = [];
        foreach (glob($project . '/vendor/magento/*/etc/module.xml') ?: [] as $file) {
            $name = $this->name(dirname($file, 2));
            $names[] = substr($name, strlen('Magento_'));
        }

        return $names;
    }
}
