<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Evals;

/**
 * One made-up situation and what the tool should do with it.
 */
final class EvalCase
{
    public const PROPOSED = 'proposed';
    public const FOR_A_PERSON = 'for_a_person';

    private string $name;

    private string $folder;

    private string $expect;

    /** @var array<string, array<string, mixed>> */
    private array $answers;

    /**
     * @param array<string, array<string, mixed>> $answers
     */
    public function __construct(string $name, string $folder, string $expect, array $answers)
    {
        $this->name = $name;
        $this->folder = $folder;
        $this->expect = $expect;
        $this->answers = $answers;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getFolder(): string
    {
        return $this->folder;
    }

    public function expectsProposal(): bool
    {
        return $this->expect === self::PROPOSED;
    }

    /**
     * @return array<string, mixed>|null A known model reply: "good" or "bad".
     */
    public function getAnswer(string $kind): ?array
    {
        return $this->answers[$kind] ?? null;
    }
}
