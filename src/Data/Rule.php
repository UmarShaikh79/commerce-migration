<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data;

/**
 * One migration rule loaded from rules/.
 */
final class Rule extends AbstractData
{
    private const ID = 'id';
    private const DESCRIPTION = 'description';
    private const HANDLER = 'handler';
    private const INSTRUCTION = 'instruction';
    private const ALLOWED_PATHS = 'allowed_paths';
    private const MAX_CHANGED_LINES = 'max_changed_lines';
    private const FORBIDDEN_RESIDUE = 'forbidden_residue';

    public function getId(): ?string
    {
        return $this->get(self::ID);
    }

    public function setId(string $id): self
    {
        $this->set(self::ID, $id);

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->get(self::DESCRIPTION);
    }

    public function setDescription(string $description): self
    {
        $this->set(self::DESCRIPTION, $description);

        return $this;
    }

    public function getHandler(): ?string
    {
        return $this->get(self::HANDLER);
    }

    public function setHandler(string $handler): self
    {
        $this->set(self::HANDLER, $handler);

        return $this;
    }

    public function getInstruction(): ?string
    {
        return $this->get(self::INSTRUCTION);
    }

    public function setInstruction(string $instruction): self
    {
        $this->set(self::INSTRUCTION, $instruction);

        return $this;
    }

    /**
     * @return string[]|null
     */
    public function getAllowedPaths(): ?array
    {
        return $this->get(self::ALLOWED_PATHS);
    }

    /**
     * @param string[] $allowedPaths
     */
    public function setAllowedPaths(array $allowedPaths): self
    {
        $this->set(self::ALLOWED_PATHS, $allowedPaths);

        return $this;
    }

    public function getMaxChangedLines(): ?int
    {
        return $this->get(self::MAX_CHANGED_LINES);
    }

    public function setMaxChangedLines(int $maxChangedLines): self
    {
        $this->set(self::MAX_CHANGED_LINES, $maxChangedLines);

        return $this;
    }

    /**
     * @return string[]|null
     */
    public function getForbiddenResidue(): ?array
    {
        return $this->get(self::FORBIDDEN_RESIDUE);
    }

    /**
     * @param string[] $forbiddenResidue
     */
    public function setForbiddenResidue(array $forbiddenResidue): self
    {
        $this->set(self::FORBIDDEN_RESIDUE, $forbiddenResidue);

        return $this;
    }
}
