<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Convert\Step;

use CommerceMigration\Service\Convert\Conversion;

/**
 * One step of the conversion. Running it again must not change the result.
 */
interface ConversionStepInterface
{
    /**
     * Name of the step, as written in the run record.
     */
    public function name(): string;

    /**
     * Does the step.
     */
    public function execute(Conversion $conversion): void;
}
