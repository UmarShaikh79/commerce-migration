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
 * A third-party package that requires Commerce or B2B.
 */
class BlockedVendorClassifier implements PackageClassifierInterface
{
    private const RULE = 'dependencies.vendor.blocked';

    /** @var \CommerceMigration\Service\Assess\FindingFactory */
    private FindingFactory $findingFactory;

    public function __construct(FindingFactory $findingFactory)
    {
        $this->findingFactory = $findingFactory;
    }

    public function supports(Package $package, Edition $edition): bool
    {
        if (str_starts_with((string) $package->getName(), 'magento/')) {
            return false;
        }

        $commerce = array_merge($edition->getCommercePackages(), $edition->getB2bPackages());
        $magento = preg_grep('#^magento/#', $package->getRequires());

        return array_intersect($magento, $commerce) !== [];
    }

    public function classify(Package $package): AssessFinding
    {
        return $this->findingFactory->create(self::RULE, $package->getName(), (string) $package->getVersion());
    }
}
