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
 * Checks that what the rule had to remove is gone.
 */
class ResidueValidator implements PatchValidatorInterface
{
    public function validate(Rule $rule, PatchContext $context): array
    {
        $problems = [];
        foreach ($rule->getForbiddenResidue() as $residue) {
            if (stripos($context->getNewCode(), $residue) === false) {
                continue;
            }

            $problems[] = 'Still contains: ' . $residue;
        }

        return $problems;
    }
}
