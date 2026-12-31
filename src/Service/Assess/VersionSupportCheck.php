<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Assess;

use CommerceMigration\Data\Assess\AssessFinding;
use Composer\Semver\Semver;

/**
 * Says which extensions cannot be installed on the target in their present version: they ask for a version of
 * PHP or of a Magento package that the target does not have. Read from the two composer.lock files, offline.
 */
class VersionSupportCheck
{
    private const RULE = 'extensions.missing';

    private FindingFactory $findingFactory;

    public function __construct(FindingFactory $findingFactory)
    {
        $this->findingFactory = $findingFactory;
    }

    /**
     * @param string $root The Commerce project.
     * @param string $target The Open Source project.
     * @return AssessFinding[] One for each extension that does not accept the target.
     */
    public function execute(string $root, string $target): array
    {
        $provided = $this->provided($target);
        if ($provided === []) {
            return [];
        }

        $findings = [];
        foreach ($this->packages($root) as $package) {
            $name = (string) ($package['name'] ?? '');
            // Magento's own packages are replaced, and ones the target already holds are settled.
            if (str_starts_with($name, 'magento/') || isset($provided[$name])) {
                continue;
            }

            if (!str_starts_with((string) ($package['type'] ?? ''), 'magento2-')) {
                continue;
            }

            $unmet = $this->unmet((array) ($package['require'] ?? []), $provided);
            if ($unmet !== []) {
                $detail = ($package['version'] ?? '') . ' asks for ' . implode(', ', $unmet);
                $findings[] = $this->findingFactory->create(self::RULE, $name, $detail);
            }
        }

        return $findings;
    }

    /**
     * @param array<string, string> $requires
     * @param array<string, string> $provided
     * @return string[]
     */
    private function unmet(array $requires, array $provided): array
    {
        $unmet = [];
        foreach ($requires as $name => $constraint) {
            if (!isset($provided[$name])) {
                continue;
            }

            if ($this->accepts($provided[$name], (string) $constraint)) {
                continue;
            }

            $unmet[] = $name . ' ' . $constraint . ' (the target has ' . $provided[$name] . ')';
        }

        return $unmet;
    }

    private function accepts(string $version, string $constraint): bool
    {
        try {
            return Semver::satisfies($version, $constraint);
        } catch (\UnexpectedValueException $exception) {
            // A constraint Composer itself cannot read says nothing either way.
            return true;
        }
    }

    /**
     * @return array<string, string> Version of each package of the target, and of PHP, by name.
     */
    private function provided(string $target): array
    {
        $provided = [];
        foreach ($this->packages($target) as $package) {
            $provided[(string) ($package['name'] ?? '')] = (string) ($package['version'] ?? '');
        }

        if ($provided !== []) {
            $provided['php'] = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '.' . PHP_RELEASE_VERSION;
        }

        return $provided;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function packages(string $project): array
    {
        $file = $project . '/composer.lock';
        if (!is_file($file)) {
            return [];
        }

        $lock = json_decode((string) file_get_contents($file), true);

        return (array) ($lock['packages'] ?? []);
    }
}
