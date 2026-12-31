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
 * Limits how much code one patch may contain.
 */
class SizeValidator implements PatchValidatorInterface
{
    private const MAX_BYTES = 20000;

    public function validate(Rule $rule, PatchContext $context): array
    {
        if (trim($context->getNewCode()) === '') {
            return ['Replacement is empty. Removing code is a decision for a person.'];
        }

        if (strlen($context->getNewCode()) > self::MAX_BYTES) {
            return ['Replacement is too large.'];
        }

        $lines = substr_count(rtrim($context->getNewCode(), "\n"), "\n") + 1;
        if ($lines > $rule->getMaxChangedLines()) {
            return ['Replacement has more lines than the rule allows.'];
        }

        return [];
    }
}
