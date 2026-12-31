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
 * What happened to one marked place.
 */
final class PatchProposal extends AbstractData
{
    private const FILE = 'file';
    private const START_LINE = 'start_line';
    private const END_LINE = 'end_line';
    private const STATUS = 'status';
    private const NOTE = 'note';
    private const MODEL = 'model';
    private const PROMPT_HASH = 'prompt_hash';
    private const NEW_CODE = 'new_code';

    /**
     * @return string|null
     */
    public function getFile(): ?string
    {
        return $this->get(self::FILE);
    }

    /**
     * @param string $file
     * @return self
     */
    public function setFile(string $file): self
    {
        $this->set(self::FILE, $file);

        return $this;
    }

    /**
     * @return int|null
     */
    public function getStartLine(): ?int
    {
        return $this->get(self::START_LINE);
    }

    /**
     * @param int $startLine
     * @return self
     */
    public function setStartLine(int $startLine): self
    {
        $this->set(self::START_LINE, $startLine);

        return $this;
    }

    /**
     * @return int|null
     */
    public function getEndLine(): ?int
    {
        return $this->get(self::END_LINE);
    }

    /**
     * @param int $endLine
     * @return self
     */
    public function setEndLine(int $endLine): self
    {
        $this->set(self::END_LINE, $endLine);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getStatus(): ?string
    {
        return $this->get(self::STATUS);
    }

    /**
     * @param string $status
     * @return self
     */
    public function setStatus(string $status): self
    {
        $this->set(self::STATUS, $status);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getNote(): ?string
    {
        return $this->get(self::NOTE);
    }

    /**
     * @param string $note
     * @return self
     */
    public function setNote(string $note): self
    {
        $this->set(self::NOTE, $note);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getModel(): ?string
    {
        return $this->get(self::MODEL);
    }

    /**
     * @param string $model
     * @return self
     */
    public function setModel(string $model): self
    {
        $this->set(self::MODEL, $model);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getPromptHash(): ?string
    {
        return $this->get(self::PROMPT_HASH);
    }

    /**
     * @param string $promptHash
     * @return self
     */
    public function setPromptHash(string $promptHash): self
    {
        $this->set(self::PROMPT_HASH, $promptHash);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getNewCode(): ?string
    {
        return $this->get(self::NEW_CODE);
    }

    /**
     * @param string $newCode
     * @return self
     */
    public function setNewCode(string $newCode): self
    {
        $this->set(self::NEW_CODE, $newCode);

        return $this;
    }
}
