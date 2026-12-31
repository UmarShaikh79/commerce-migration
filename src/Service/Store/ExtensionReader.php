<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Store;

use CommerceMigration\Exception\VerifyException;

/**
 * The extensions a project carries: third party packages and enabled modules under app/code.
 */
class ExtensionReader
{
    /**
     * @param string $projectDir
     * @return string[] Package and module names.
     * @throws VerifyException
     */
    public function execute(string $projectDir): array
    {
        $lock = $projectDir . '/composer.lock';
        if (!is_file($lock)) {
            throw new VerifyException('No composer.lock in ' . $projectDir);
        }

        $names = [];
        $packages = json_decode((string) file_get_contents($lock), true, 512, JSON_THROW_ON_ERROR)['packages'] ?? [];
        foreach ($packages as $package) {
            if (($package['type'] ?? '') !== 'magento2-module' || str_starts_with($package['name'], 'magento/')) {
                continue;
            }

            $names[] = $package['name'];
        }

        return array_merge($names, $this->localModules($projectDir));
    }

    private function localModules(string $projectDir): array
    {
        $config = $projectDir . '/app/etc/config.php';
        $enabled = is_file($config) ? ((require $config)['modules'] ?? []) : [];
        $names = [];
        foreach (glob($projectDir . '/app/code/*/*', GLOB_ONLYDIR) ?: [] as $module) {
            $name = basename(dirname($module)) . '_' . basename($module);
            if (($enabled[$name] ?? 0) === 1) {
                $names[] = $name;
            }
        }

        return $names;
    }
}
