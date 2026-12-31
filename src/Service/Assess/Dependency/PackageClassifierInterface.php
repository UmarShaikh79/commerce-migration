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

/**
 * One class per package rule.
 */
interface PackageClassifierInterface
{
    public function supports(Package $package, Edition $edition): bool;

    public function classify(Package $package): AssessFinding;
}
