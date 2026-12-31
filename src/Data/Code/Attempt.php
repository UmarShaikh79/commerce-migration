<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Code;

use CommerceMigration\Data\AbstractData;

/**
 * One answer for one marked place, kept for later runs.
 */
final class Attempt extends AbstractData
{
    public const REJECTED = 'rejected';
    /** Returned for the sake of another line, so it is never held against this answer. */
    public const HELD = 'held';
    public const DECLINED = 'declined';
    public const PROPOSED = 'proposed';
    public const APPLIED = 'applied';

    private const RULE = 'rule';
    private const STAMP = 'stamp';
    private const PLACE = 'place';
    private const FILE = 'file';
    private const OUTCOME = 'outcome';
    private const CODE = 'code';
    private const PROBLEM = 'problem';
    private const SOURCE = 'source';
    private const RESULT = 'result';

    public function getRule(): string
    {
        return (string) $this->get(self::RULE);
    }

    public function setRule(string $rule): self
    {
        $this->set(self::RULE, $rule);

        return $this;
    }

    public function getStamp(): string
    {
        return (string) $this->get(self::STAMP);
    }

    public function setStamp(string $stamp): self
    {
        $this->set(self::STAMP, $stamp);

        return $this;
    }

    public function getPlace(): string
    {
        return (string) $this->get(self::PLACE);
    }

    public function setPlace(string $place): self
    {
        $this->set(self::PLACE, $place);

        return $this;
    }

    public function getFile(): string
    {
        return (string) $this->get(self::FILE);
    }

    public function setFile(string $file): self
    {
        $this->set(self::FILE, $file);

        return $this;
    }

    public function getOutcome(): string
    {
        return (string) $this->get(self::OUTCOME);
    }

    public function setOutcome(string $outcome): self
    {
        $this->set(self::OUTCOME, $outcome);

        return $this;
    }

    public function getCode(): string
    {
        return (string) $this->get(self::CODE);
    }

    public function setCode(string $code): self
    {
        $this->set(self::CODE, $code);

        return $this;
    }

    public function getProblem(): string
    {
        return (string) $this->get(self::PROBLEM);
    }

    public function setProblem(string $problem): self
    {
        $this->set(self::PROBLEM, $problem);

        return $this;
    }

    public function getSource(): string
    {
        return (string) $this->get(self::SOURCE);
    }

    public function setSource(string $source): self
    {
        $this->set(self::SOURCE, $source);

        return $this;
    }

    public function getResult(): string
    {
        return (string) $this->get(self::RESULT);
    }

    public function setResult(string $result): self
    {
        $this->set(self::RESULT, $result);

        return $this;
    }
}
