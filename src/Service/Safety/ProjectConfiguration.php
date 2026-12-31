<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Safety;

use CommerceMigration\Exception\UpgradeException;
use CommerceMigration\Mapper\Safety\SettingEntryMapper;

/**
 * The configuration files of the Magento project that runs the test copy.
 */
class ProjectConfiguration
{
    private const MARKER = 'migration_safety';

    /** @var \CommerceMigration\Mapper\Safety\SettingEntryMapper */
    private SettingEntryMapper $entryMapper;

    public function __construct(SettingEntryMapper $entryMapper)
    {
        $this->entryMapper = $entryMapper;
    }

    /**
     * Values that config.php or env.php lock. They win over the database, so the rules must see them.
     *
     * @param string $projectDir
     * @return \CommerceMigration\Data\Safety\SettingEntry[]
     */
    public function lockedEntries(string $projectDir): array
    {
        $system = array_replace_recursive(
            $this->read($projectDir . '/app/etc/config.php')['system'] ?? [],
            $this->read($projectDir . '/app/etc/env.php')['system'] ?? []
        );
        $entries = [];
        foreach ($system['default'] ?? [] as $section => $values) {
            array_push($entries, ...$this->flatten('default', '0', (string) $section, $values));
        }

        foreach (['websites', 'stores'] as $scope) {
            foreach ($system[$scope] ?? [] as $code => $sections) {
                foreach ($sections as $section => $values) {
                    array_push($entries, ...$this->flatten($scope, (string) $code, (string) $section, $values));
                }
            }
        }

        return $entries;
    }

    /**
     * @param string $projectDir
     * @return string[] Payment method codes that any module of the project declares.
     */
    public function paymentCodes(string $projectDir): array
    {
        $codes = [];
        $files = array_merge(
            glob($projectDir . '/app/code/*/*/etc/config.xml') ?: [],
            glob($projectDir . '/vendor/*/*/etc/config.xml') ?: [],
            glob($projectDir . '/vendor/*/*/src/etc/config.xml') ?: []
        );
        foreach ($files as $file) {
            $xml = simplexml_load_file($file);
            if ($xml === false) {
                throw new UpgradeException('Cannot read ' . $file . ' for its payment methods.');
            }

            foreach ($xml->xpath('/config/default/payment/*[active]') ?: [] as $method) {
                $codes[$method->getName()] = true;
            }
        }

        return array_keys($codes);
    }

    /**
     * @param string $projectDir
     * @param string[] $allowed
     * @return string[] Addresses in env.php that are not on this machine.
     */
    public function outsideAddresses(string $projectDir, array $allowed = []): array
    {
        return (new EnvironmentAddresses())->outside($this->read($projectDir . '/app/etc/env.php'), $allowed);
    }

    /**
     * @param string $projectDir
     * @return string[] The encryption keys, oldest first.
     */
    public function cryptKeys(string $projectDir): array
    {
        $keys = trim((string) ($this->read($projectDir . '/app/etc/env.php')['crypt']['key'] ?? ''));

        return $keys === '' ? [] : preg_split('/\s+/', $keys);
    }

    public function isSecured(string $projectDir): bool
    {
        return isset($this->read($projectDir . '/app/etc/env.php')[self::MARKER]);
    }

    /**
     * Turns cron and the queue consumers off, and locks the safe value over every locked one.
     *
     * @param string $projectDir
     * @param \CommerceMigration\Data\Safety\SettingChange[] $changes Changes of locked entries.
     * @param string $runDir
     * @return void
     */
    public function secure(string $projectDir, array $changes, string $runDir): void
    {
        $file = $projectDir . '/app/etc/env.php';
        $environment = $this->read($file);
        if (!is_file($runDir . '/env.php.before')) {
            copy($file, $runDir . '/env.php.before');
            chmod($runDir . '/env.php.before', 0600);
        }

        $environment['cron']['enabled'] = 0;
        $environment['cron_consumers_runner']['cron_run'] = false;
        $environment[self::MARKER] = true;
        foreach ($changes as $change) {
            $entry = $change->getEntry();
            $keys = explode('/', (string) $entry->getPath());
            if ($entry->getScope() !== 'default') {
                array_unshift($keys, (string) $entry->getScopeKey());
            }

            $target = &$environment['system'][(string) $entry->getScope()];
            foreach ($keys as $key) {
                $target = &$target[$key];
            }

            $target = $change->getValue();
            unset($target);
        }

        file_put_contents($file, "<?php\nreturn " . var_export($environment, true) . ";\n");
    }

    private function read(string $file): array
    {
        if (!is_file($file)) {
            return [];
        }

        // A copy of the values, not the cached first read of the file.
        if (function_exists('opcache_invalidate')) {
            opcache_invalidate($file, true);
        }

        return (array) require $file;
    }

    private function flatten(string $scope, string $key, string $path, mixed $value): array
    {
        if (is_array($value)) {
            $entries = [];
            foreach ($value as $name => $child) {
                array_push($entries, ...$this->flatten($scope, $key, $path . '/' . $name, $child));
            }

            return $entries;
        }

        $row = ['scope' => $scope, 'scope_id' => $key, 'path' => $path, 'value' => $value, 'locked' => true];

        return [$this->entryMapper->map($row)];
    }
}
