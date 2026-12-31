<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Mapper;

use CommerceMigration\Data\Rule;
use CommerceMigration\Exception\RuleException;

/**
 * Turns a parsed rule file into a Rule, rejecting anything unexpected.
 */
class RuleMapper
{
    public const HANDLERS = ['deterministic', 'ai_assisted', 'manual'];

    private const KEYS = [
        'id',
        'description',
        'handler',
        'instruction',
        'allowed_paths',
        'max_changed_lines',
        'forbidden_residue',
    ];

    /**
     * @param array<string, mixed> $row
     */
    public function map(array $row): Rule
    {
        $unknown = array_diff(array_keys($row), self::KEYS);
        if ($unknown !== []) {
            throw new RuleException('Unknown rule keys: ' . implode(', ', $unknown));
        }

        $missing = array_diff(self::KEYS, array_keys($row));
        if ($missing !== []) {
            throw new RuleException('Missing rule keys: ' . implode(', ', $missing));
        }

        if (!in_array($row['handler'], self::HANDLERS, true)) {
            throw new RuleException('Unknown rule handler.');
        }

        if ((int) $row['max_changed_lines'] < 1) {
            throw new RuleException('max_changed_lines must be a positive number.');
        }

        $rule = new Rule();
        $rule->setId((string) $row['id']);
        $rule->setDescription((string) $row['description']);
        $rule->setHandler((string) $row['handler']);
        $rule->setInstruction((string) $row['instruction']);
        $rule->setAllowedPaths((array) $row['allowed_paths']);
        $rule->setMaxChangedLines((int) $row['max_changed_lines']);
        $rule->setForbiddenResidue((array) $row['forbidden_residue']);

        return $rule;
    }
}
