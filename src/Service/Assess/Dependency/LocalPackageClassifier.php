<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Assess\Dependency;

use CommerceMigration\Data\Assess\AssessFinding;
use CommerceMigration\Data\Assess\Edition;
use CommerceMigration\Data\Assess\Package;
use CommerceMigration\Service\Assess\FindingFactory;

/**
 * A package installed from a local path.
 */
class LocalPackageClassifier implements PackageClassifierInterface
{
    private const RULE = 'dependencies.local.keep';

    /** @var \CommerceMigration\Service\Assess\FindingFactory */
    private FindingFactory $findingFactory;

    public function __construct(FindingFactory $findingFactory)
    {
        $this->findingFactory = $findingFactory;
    }

    public function supports(Package $package, Edition $edition): bool
    {
        return $package->getDistType() === 'path';
    }

    public function classify(Package $package): AssessFinding
    {
        return $this->findingFactory->create(self::RULE, $package->getName(), (string) $package->getVersion());
    }
}
