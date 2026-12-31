<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data;

/**
 * Raw model reply with its timing figures.
 */
final class ModelReply extends AbstractData
{
    private const CONTENT = 'content';
    private const PROMPT_TOKENS = 'prompt_tokens';
    private const OUTPUT_TOKENS = 'output_tokens';

    public function getContent(): ?string
    {
        return $this->get(self::CONTENT);
    }

    public function setContent(string $content): self
    {
        $this->set(self::CONTENT, $content);

        return $this;
    }

    public function getPromptTokens(): ?int
    {
        return $this->get(self::PROMPT_TOKENS);
    }

    public function setPromptTokens(int $promptTokens): self
    {
        $this->set(self::PROMPT_TOKENS, $promptTokens);

        return $this;
    }

    public function getOutputTokens(): ?int
    {
        return $this->get(self::OUTPUT_TOKENS);
    }

    public function setOutputTokens(int $outputTokens): self
    {
        $this->set(self::OUTPUT_TOKENS, $outputTokens);

        return $this;
    }
}
