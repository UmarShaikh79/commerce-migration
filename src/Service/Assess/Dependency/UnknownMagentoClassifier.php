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
 * A Magento package on no list.
 */
class UnknownMagentoClassifier implements PackageClassifierInterface
{
    private const RULE = 'dependencies.magento.unknown';

    /** @var \CommerceMigration\Service\Assess\FindingFactory */
    private FindingFactory $findingFactory;

    public function __construct(FindingFactory $findingFactory)
    {
        $this->findingFactory = $findingFactory;
    }

    public function supports(Package $package, Edition $edition): bool
    {
        if (!str_starts_with((string) $package->getName(), 'magento/')) {
            return false;
        }

        return !in_array($package->getName(), $edition->getTargetPackages(), true);
    }

    public function classify(Package $package): AssessFinding
    {
        return $this->findingFactory->create(self::RULE, $package->getName(), (string) $package->getVersion());
    }
}
