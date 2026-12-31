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
 * Applies one rule to a fixed list of package names.
 */
class NameListClassifier implements PackageClassifierInterface
{
    /** @var \CommerceMigration\Service\Assess\FindingFactory */
    private FindingFactory $findingFactory;

    /** @var string */
    private string $ruleId;

    /** @var string[] */
    private array $names;

    public function __construct(FindingFactory $findingFactory, string $ruleId, array $names)
    {
        $this->findingFactory = $findingFactory;
        $this->ruleId = $ruleId;
        $this->names = $names;
    }

    public function supports(Package $package, Edition $edition): bool
    {
        return in_array($package->getName(), $this->names, true);
    }

    public function classify(Package $package): AssessFinding
    {
        return $this->findingFactory->create($this->ruleId, $package->getName(), (string) $package->getVersion());
    }
}
