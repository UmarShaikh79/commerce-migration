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
 * What the model proposes for one question, with the lines it quotes.
 */
class Draft extends AbstractData
{
    private const QUESTION = 'question';
    private const ANSWER = 'answer';
    private const QUOTES = 'quotes';
    private const MODEL = 'model';
    private const PROMPT_HASH = 'prompt_hash';
    private const EXPLANATION = 'explanation';
    private const SOURCE = 'source';

    public function getQuestion(): string
    {
        return $this->get(self::QUESTION) ?? '';
    }

    public function setQuestion(string $question): self
    {
        $this->set(self::QUESTION, $question);

        return $this;
    }

    public function getAnswer(): array
    {
        return $this->get(self::ANSWER) ?? [];
    }

    public function setAnswer(array $answer): self
    {
        $this->set(self::ANSWER, $answer);

        return $this;
    }

    public function getQuotes(): array
    {
        return $this->get(self::QUOTES) ?? [];
    }

    public function setQuotes(array $quotes): self
    {
        $this->set(self::QUOTES, $quotes);

        return $this;
    }

    public function getModel(): string
    {
        return $this->get(self::MODEL) ?? '';
    }

    public function setModel(string $model): self
    {
        $this->set(self::MODEL, $model);

        return $this;
    }

    public function getPromptHash(): string
    {
        return $this->get(self::PROMPT_HASH) ?? '';
    }

    public function setPromptHash(string $promptHash): self
    {
        $this->set(self::PROMPT_HASH, $promptHash);

        return $this;
    }

    public function getExplanation(): array
    {
        return $this->get(self::EXPLANATION) ?? [];
    }

    public function setExplanation(array $explanation): self
    {
        $this->set(self::EXPLANATION, $explanation);

        return $this;
    }

    public function getSource(): string
    {
        return $this->get(self::SOURCE) ?? '';
    }

    public function setSource(string $source): self
    {
        $this->set(self::SOURCE, $source);

        return $this;
    }
}
