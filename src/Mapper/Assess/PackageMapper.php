<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Mapper\Assess;

use CommerceMigration\Data\Assess\Package;

/**
 * Turns a composer.lock entry into a Package.
 */
class PackageMapper
{
    /**
     * @param array<string, mixed> $row
     * @return Package
     */
    public function map(array $row): Package
    {
        $requires = array_keys((array) ($row['require'] ?? []));
        $namespaces = array_keys((array) ($row['autoload']['psr-4'] ?? []));

        $package = new Package();
        $package->setName((string) ($row['name'] ?? ''));
        $package->setVersion((string) ($row['version'] ?? ''));
        $package->setType((string) ($row['type'] ?? ''));
        $package->setDistType((string) ($row['dist']['type'] ?? ''));
        $package->setRequires($requires);
        $package->setNamespaces($namespaces);

        return $package;
    }
}
