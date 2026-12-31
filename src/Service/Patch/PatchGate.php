<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Patch;

use CommerceMigration\Data\Finding;
use CommerceMigration\Data\PatchContext;
use CommerceMigration\Data\Proposal;
use CommerceMigration\Data\Rule;
use CommerceMigration\Validator\PatchValidatorInterface;

/**
 * Runs every validator on a proposed patch. Rules cannot switch a validator off.
 */
class PatchGate
{
    /** @var \CommerceMigration\Validator\PatchValidatorInterface[] */
    private array $validators;

    /** @var \CommerceMigration\Service\Patch\LineRange */
    private LineRange $lineRange;

    /**
     * @param PatchValidatorInterface[] $validators
     */
    public function __construct(array $validators, LineRange $lineRange)
    {
        $this->validators = $validators;
        $this->lineRange = $lineRange;
    }

    /**
     * @return string[] Problems; empty means the patch may be shown for approval.
     */
    public function check(Rule $rule, Finding $finding, string $source, Proposal $proposal): array
    {
        $context = new PatchContext();
        $context->setOriginalCode($this->lineRange->read($source, $finding));
        $context->setNewCode($proposal->getNewCode());
        $context->setPatchedFile($this->lineRange->replace($source, $finding, $proposal->getNewCode()));

        $problems = [];
        foreach ($this->validators as $validator) {
            $problems = array_merge($problems, $validator->validate($rule, $context));
        }

        return $problems;
    }
}
