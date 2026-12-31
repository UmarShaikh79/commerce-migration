<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Assess\Dependency;

use CommerceMigration\Data\Assess\Assessment;
use CommerceMigration\Data\Assess\Edition;
use CommerceMigration\Data\Assess\Package;

/**
 * Gives each package the first rule that matches.
 */
class DependencyAssessor
{
    /** @var PackageClassifierInterface[] */
    private array $classifiers;

    /**
     * @param PackageClassifierInterface[] $classifiers In order of priority.
     */
    public function __construct(array $classifiers)
    {
        $this->classifiers = $classifiers;
    }

    /**
     * @param Package[] $packages
     * @param Edition $edition
     * @return Assessment
     */
    public function execute(array $packages, Edition $edition): Assessment
    {
        $findings = [];
        $unchecked = [];
        foreach ($packages as $package) {
            $classifier = $this->classifierFor($package, $edition);
            if ($classifier !== null) {
                $findings[] = $classifier->classify($package);
                continue;
            }

            if ($this->isExtension($package, $edition)) {
                $unchecked[] = $package;
            }
        }

        $assessment = new Assessment();
        $assessment->setFindings($findings);
        $assessment->setUncheckedPackages($unchecked);

        return $assessment;
    }

    private function classifierFor(Package $package, Edition $edition): ?PackageClassifierInterface
    {
        foreach ($this->classifiers as $classifier) {
            if ($classifier->supports($package, $edition)) {
                return $classifier;
            }
        }

        return null;
    }

    /**
     * A third-party Magento extension, whose support for the target is not known without Composer.
     */
    private function isExtension(Package $package, Edition $edition): bool
    {
        if (!str_starts_with((string) $package->getType(), 'magento2-')) {
            return false;
        }

        return !in_array($package->getName(), $edition->getTargetPackages(), true);
    }
}
