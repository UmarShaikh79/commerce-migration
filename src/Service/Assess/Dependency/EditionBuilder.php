<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Assess\Dependency;

use CommerceMigration\Data\Assess\Edition;
use CommerceMigration\Data\Assess\Package;
use CommerceMigration\Exception\AssessException;

/**
 * Works out what belongs to Commerce and B2B from the editions' own requirements.
 */
class EditionBuilder
{
    private const COMMUNITY = 'magento/product-community-edition';
    private const COMMERCE = 'magento/product-enterprise-edition';
    private const B2B = ['magento/extension-b2b', 'magento/security-package-b2b'];

    /** @var string[] */
    private array $targetPackages;

    /**
     * @param string[] $targetPackages
     */
    public function __construct(array $targetPackages)
    {
        $this->targetPackages = $targetPackages;
    }

    /**
     * @param Package[] $packages
     * @return Edition
     */
    public function execute(array $packages): Edition
    {
        $byName = [];
        foreach ($packages as $package) {
            $byName[$package->getName()] = $package;
        }

        if (!isset($byName[self::COMMERCE])) {
            throw new AssessException('Not an Adobe Commerce project: ' . self::COMMERCE . ' is not installed.');
        }

        $community = $this->reach($byName, [self::COMMUNITY], []);
        $commerce = $this->reach($byName, [self::COMMERCE], $community);
        $b2b = $this->reach($byName, self::B2B, array_merge($community, $commerce));
        $commerce = $this->adobeOnly($commerce);
        $b2b = $this->adobeOnly($b2b);
        $modules = $this->modules($byName, array_merge($commerce, $b2b));

        $edition = new Edition();
        $edition->setTargetPackages($this->targetPackages);
        $edition->setBaseOnlyPackages(array_values(array_diff($community, $this->targetPackages)));
        $edition->setCommercePackages($commerce);
        $edition->setB2bPackages($b2b);
        $edition->setCommerceModules($modules);

        return $edition;
    }

    /**
     * Magento packages that are not in the target. Bundled third-party packages are not Commerce features.
     *
     * @param string[] $names
     * @return string[]
     */
    private function adobeOnly(array $names): array
    {
        $magento = preg_grep('#^magento/#', $names);

        return array_values(array_diff($magento, $this->targetPackages));
    }

    /**
     * Installed packages reachable from the start packages, without the excluded ones.
     *
     * @param array<string, Package> $byName
     * @param string[] $start
     * @param string[] $exclude
     * @return string[]
     */
    private function reach(array $byName, array $start, array $exclude): array
    {
        $excluded = array_flip($exclude);
        $seen = [];
        $queue = $start;
        while ($queue !== []) {
            $name = array_pop($queue);
            if (isset($seen[$name])) {
                continue;
            }

            if (isset($excluded[$name])) {
                continue;
            }

            if (!isset($byName[$name])) {
                continue;
            }

            $seen[$name] = true;
            $queue = array_merge($queue, $byName[$name]->getRequires());
        }

        return array_keys($seen);
    }

    /**
     * Module names, such as Reward, from the Magento namespaces of the packages.
     *
     * @param array<string, Package> $byName
     * @param string[] $names
     * @return string[]
     */
    private function modules(array $byName, array $names): array
    {
        $modules = [];
        foreach ($names as $name) {
            $namespaces = implode("\n", $byName[$name]->getNamespaces());
            preg_match_all('#^Magento\\\\([A-Za-z0-9]+)\\\\$#m', $namespaces, $matches);
            $modules = array_merge($modules, $matches[1]);
        }

        $modules = array_values(array_unique($modules));
        sort($modules);

        return $modules;
    }
}
