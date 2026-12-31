<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Evals;

/**
 * How one case ended.
 */
final class Verdict
{
    public const PASSED = 'passed';
    public const LEFT_CORRECTLY = 'left_correctly';
    public const MISSED = 'missed';
    public const WRONG_ACCEPTED = 'wrong_accepted';
    public const ERROR = 'error';

    private string $outcome;

    private string $note;

    public function __construct(string $outcome, string $note = '')
    {
        $this->outcome = $outcome;
        $this->note = $note;
    }

    public function getOutcome(): string
    {
        return $this->outcome;
    }

    public function getNote(): string
    {
        return $this->note;
    }
}
