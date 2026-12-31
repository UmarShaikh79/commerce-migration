<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Handover;

use CommerceMigration\Data\AbstractData;

/**
 * Something a step could not answer. It holds names and counts, never rows.
 */
class Question extends AbstractData
{
    private const ID = 'id';
    private const STEP = 'step';
    private const FOUND = 'found';
    private const FACTS = 'facts';
    private const ANSWER_GOES_TO = 'answer_goes_to';
    private const STATE = 'state';
    private const BY = 'by';
    private const AT = 'at';
    private const REASON = 'reason';

    public function getId(): string
    {
        return $this->get(self::ID) ?? '';
    }

    public function setId(string $id): self
    {
        $this->set(self::ID, $id);

        return $this;
    }

    public function getStep(): string
    {
        return $this->get(self::STEP) ?? '';
    }

    public function setStep(string $step): self
    {
        $this->set(self::STEP, $step);

        return $this;
    }

    public function getFound(): string
    {
        return $this->get(self::FOUND) ?? '';
    }

    public function setFound(string $found): self
    {
        $this->set(self::FOUND, $found);

        return $this;
    }

    public function getFacts(): array
    {
        return $this->get(self::FACTS) ?? [];
    }

    public function setFacts(array $facts): self
    {
        $this->set(self::FACTS, $facts);

        return $this;
    }

    public function getAnswerGoesTo(): string
    {
        return $this->get(self::ANSWER_GOES_TO) ?? '';
    }

    public function setAnswerGoesTo(string $answerGoesTo): self
    {
        $this->set(self::ANSWER_GOES_TO, $answerGoesTo);

        return $this;
    }

    public function getState(): string
    {
        return $this->get(self::STATE) ?? '';
    }

    public function setState(string $state): self
    {
        $this->set(self::STATE, $state);

        return $this;
    }

    public function getBy(): string
    {
        return $this->get(self::BY) ?? '';
    }

    public function setBy(string $by): self
    {
        $this->set(self::BY, $by);

        return $this;
    }

    public function getAt(): string
    {
        return $this->get(self::AT) ?? '';
    }

    public function setAt(string $at): self
    {
        $this->set(self::AT, $at);

        return $this;
    }

    public function getReason(): string
    {
        return $this->get(self::REASON) ?? '';
    }

    public function setReason(string $reason): self
    {
        $this->set(self::REASON, $reason);

        return $this;
    }
}
