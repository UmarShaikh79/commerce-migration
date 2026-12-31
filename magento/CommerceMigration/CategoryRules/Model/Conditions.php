<?php
/**
 * @package CommerceMigration_CategoryRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryRules\Model;

use CommerceMigration\CategoryRules\Exception\RuleException;

/**
 * The stored list of conditions.
 */
class Conditions
{
    public const OPERATORS = ['eq', 'neq', 'like', 'gt', 'gteq', 'lt', 'lteq'];

    /**
     * Read the conditions.
     *
     * @param string $serialized JSON list of attribute, operator, value and logic.
     * @return array<int, array{attribute: string, operator: string, value: string, logic: string}>
     * @throws RuleException
     */
    public function read(string $serialized): array
    {
        $rows = json_decode($serialized, true);
        if (!is_array($rows)) {
            return [];
        }

        if ($rows === []) {
            return [];
        }

        $conditions = [];
        foreach ($rows as $row) {
            $conditions[] = $this->condition(
                (string) ($row['attribute'] ?? ''),
                (string) ($row['operator'] ?? ''),
                (string) ($row['value'] ?? ''),
                (string) ($row['logic'] ?? 'OR')
            );
        }

        return $conditions;
    }

    /**
     * One condition per line: attribute operator value, optionally ending in AND or OR.
     *
     * @param string $text
     * @return string JSON.
     * @throws RuleException
     */
    public function fromText(string $text): string
    {
        $conditions = [];
        foreach (array_filter(array_map('trim', explode("\n", $text))) as $line) {
            if (!preg_match('/^(\w+)\s+(\w+)\s+(.+?)(?:\s+(AND|OR))?$/', $line, $parts)) {
                throw new RuleException(__('Cannot read the line "%1".', $line));
            }

            $conditions[] = $this->condition($parts[1], $parts[2], $parts[3], $parts[4] ?? 'OR');
        }

        if ($conditions === []) {
            throw new RuleException(__('Enter at least one condition.'));
        }

        return (string) json_encode($conditions);
    }

    /**
     * Condition the conditions.
     *
     * @param string $attribute
     * @param string $operator
     * @param string $value
     * @param string $logic How this condition joins the next one.
     * @return array{attribute: string, operator: string, value: string, logic: string}
     * @throws RuleException
     */
    private function condition(string $attribute, string $operator, string $value, string $logic): array
    {
        if ($attribute === '') {
            throw new RuleException(__('Unknown condition: %1 %2.', $attribute, $operator));
        }

        if (!in_array($operator, self::OPERATORS, true)) {
            throw new RuleException(__('Unknown condition: %1 %2.', $attribute, $operator));
        }

        return [
            'attribute' => $attribute,
            'operator' => $operator,
            'value' => $value,
            'logic' => strtoupper($logic) === 'AND' ? 'AND' : 'OR',
        ];
    }
}
