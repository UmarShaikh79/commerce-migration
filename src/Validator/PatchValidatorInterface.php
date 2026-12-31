<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Validator;

use CommerceMigration\Data\PatchContext;
use CommerceMigration\Data\Rule;

/**
 * One gate a proposed patch must pass.
 */
interface PatchValidatorInterface
{
    /**
     * @return string[] Problems found; empty when the patch passes.
     */
    public function validate(Rule $rule, PatchContext $context): array;
}
