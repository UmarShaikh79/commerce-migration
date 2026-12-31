<?php
/**
 * @package CommerceMigration_CategoryRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryRules\Service;

use CommerceMigration\CategoryRules\Exception\RuleException;
use CommerceMigration\CategoryRules\Model\Conditions;
use CommerceMigration\CategoryRules\Model\ResourceModel\Rules;

/**
 * Saves and removes rules.
 */
class RuleService
{
    /** @var \CommerceMigration\CategoryRules\Model\ResourceModel\Rules */
    private Rules $rules;

    /** @var \CommerceMigration\CategoryRules\Model\Conditions */
    private Conditions $conditions;

    /**
     * Constructor.
     *
     * @param Rules $rules
     * @param Conditions $conditions
     */
    public function __construct(
        Rules $rules,
        Conditions $conditions
    ) {
        $this->rules = $rules;
        $this->conditions = $conditions;
    }

    /**
     * Save the rule service.
     *
     * @param int $categoryId
     * @param string $text
     * @return void
     * @throws RuleException
     */
    public function save(int $categoryId, string $text): void
    {
        if ($categoryId < 2) {
            throw new RuleException(__('Enter a category.'));
        }

        $this->rules->save($categoryId, $this->conditions->fromText($text));
    }

    /**
     * Delete the rule service.
     *
     * @param int $ruleId
     * @return void
     */
    public function delete(int $ruleId): void
    {
        $this->rules->delete($ruleId);
    }
}
