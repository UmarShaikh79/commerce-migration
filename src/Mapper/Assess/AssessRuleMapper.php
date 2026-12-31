<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Mapper\Assess;

use CommerceMigration\Data\Assess\AssessRule;
use CommerceMigration\Exception\RuleException;

/**
 * Turns a parsed assessment rule file into an AssessRule.
 */
class AssessRuleMapper
{
    private const KEYS = ['id', 'class', 'description', 'page', 'status', 'when', 'action', 'check', 'gap'];
    private const CLASSES = ['automatic', 'ai_assisted', 'decision', 'unsupported'];
    private const STATUSES = ['built', 'partly', 'not_built'];
    private const NO_GAP = 'none';

    /**
     * @param array<string, mixed> $row
     * @return AssessRule
     */
    public function map(array $row): AssessRule
    {
        if (array_keys($row) !== self::KEYS) {
            throw new RuleException('An assessment rule needs exactly: ' . implode(', ', self::KEYS));
        }

        if (!in_array($row['class'], self::CLASSES, true)) {
            throw new RuleException('Unknown rule class in ' . $row['id']);
        }

        if (!in_array($row['status'], self::STATUSES, true)) {
            throw new RuleException('Unknown rule status in ' . $row['id']);
        }

        foreach (self::KEYS as $key) {
            if (trim((string) $row[$key]) === '') {
                throw new RuleException('Empty ' . $key . ' in ' . $row['id']);
            }
        }

        $hasGap = $row['gap'] !== self::NO_GAP;
        if ($hasGap === ($row['status'] === 'built')) {
            throw new RuleException('A built rule has no gap and any other rule names one: ' . $row['id']);
        }

        $rule = new AssessRule();
        $rule->setId((string) $row['id']);
        $rule->setFindingClass((string) $row['class']);
        $rule->setDescription((string) $row['description']);
        $rule->setPage((string) $row['page']);
        $rule->setStatus((string) $row['status']);
        $rule->setWhen((string) $row['when']);
        $rule->setAction((string) $row['action']);
        $rule->setCheck((string) $row['check']);
        $rule->setGap((string) $row['gap']);

        return $rule;
    }
}
