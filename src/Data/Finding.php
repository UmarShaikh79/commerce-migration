<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data;

/**
 * A place in the project copy that a rule matched. The pipeline, never the model, sets the target.
 */
final class Finding extends AbstractData
{
    private const FILE = 'file';
    private const START_LINE = 'start_line';
    private const END_LINE = 'end_line';

    public function getFile(): ?string
    {
        return $this->get(self::FILE);
    }

    public function setFile(string $file): self
    {
        $this->set(self::FILE, $file);

        return $this;
    }

    public function getStartLine(): ?int
    {
        return $this->get(self::START_LINE);
    }

    public function setStartLine(int $startLine): self
    {
        $this->set(self::START_LINE, $startLine);

        return $this;
    }

    public function getEndLine(): ?int
    {
        return $this->get(self::END_LINE);
    }

    public function setEndLine(int $endLine): self
    {
        $this->set(self::END_LINE, $endLine);

        return $this;
    }
}
