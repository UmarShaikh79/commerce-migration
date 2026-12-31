<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade\Module;

use CommerceMigration\Data\Upgrade\CompanySettings;
use CommerceMigration\Exception\UpgradeException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads migration/company.yaml of the project being migrated. No file means nothing was decided.
 */
class CompanySettingsLoader
{
    public const FILE = 'migration/company.yaml';

    /**
     * @param string $projectDir
     * @return CompanySettings
     * @throws UpgradeException
     */
    public function load(string $projectDir): CompanySettings
    {
        $settings = new CompanySettings();
        $file = rtrim($projectDir, '/') . '/' . self::FILE;
        if (!is_file($file)) {
            return $settings;
        }

        try {
            $values = (array) Yaml::parseFile($file);
        } catch (ParseException $exception) {
            throw new UpgradeException(self::FILE . ' is not valid YAML: ' . $exception->getMessage());
        }

        $statuses = [];
        foreach ((array) ($values['statuses'] ?? []) as $value => $status) {
            $statuses[(int) $value] = $this->status((int) $value, (array) $status);
        }

        $role = $values['role_for_members_without_one'] ?? null;
        $settings->setStatuses($statuses);
        $settings->setWebsiteStatuses($this->websites((array) ($values['websites'] ?? []), $statuses));
        $settings->setFallbackRole($role === null ? null : (string) $role);

        return $settings;
    }

    /**
     * @return array{label: string, can_login: bool, can_order: bool}
     * @throws UpgradeException
     */
    private function status(int $value, array $status): array
    {
        $label = $status['label'] ?? '';
        if (!is_string($label) || $label === '') {
            throw new UpgradeException(self::FILE . ": status $value needs a label.");
        }

        foreach (['can_login', 'can_order'] as $flag) {
            if (!is_bool($status[$flag] ?? null)) {
                throw new UpgradeException(self::FILE . ": status $value needs $flag set to true or false.");
            }
        }

        return ['label' => $label, 'can_login' => $status['can_login'], 'can_order' => $status['can_order']];
    }

    /**
     * A website changes what a declared status allows. It does not add statuses: a company belongs to none.
     *
     * @return array<string, array<int, array<string, mixed>>> Website code => every status as it is there.
     * @throws UpgradeException
     */
    private function websites(array $websites, array $statuses): array
    {
        $result = [];
        foreach ($websites as $code => $values) {
            $result[(string) $code] = $statuses;
            foreach ((array) ($values['statuses'] ?? []) as $value => $change) {
                if (!isset($statuses[$value])) {
                    throw new UpgradeException(
                        self::FILE . ": declare status $value under statuses before website $code changes it."
                    );
                }

                $merged = array_replace($statuses[$value], (array) $change);
                $result[(string) $code][$value] = $this->status((int) $value, $merged);
            }
        }

        return $result;
    }
}
