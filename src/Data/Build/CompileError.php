<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Build;

use CommerceMigration\Data\AbstractData;

/**
 * One error a bin/magento step stopped on.
 */
final class CompileError extends AbstractData
{
    private const MESSAGE = 'message';
    private const FILE = 'file';
    private const LINE = 'line';

    /**
     * @return string
     */
    public function getMessage(): string
    {
        return $this->get(self::MESSAGE) ?? '';
    }

    /**
     * @param string $message
     * @return self
     */
    public function setMessage(string $message): self
    {
        $this->set(self::MESSAGE, $message);

        return $this;
    }

    /**
     * @return string Path inside the project, or nothing when the error names none.
     */
    public function getFile(): string
    {
        return $this->get(self::FILE) ?? '';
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
     * @return int
     */
    public function getLine(): int
    {
        return $this->get(self::LINE) ?? 0;
    }

    /**
     * @param int $line
     * @return self
     */
    public function setLine(int $line): self
    {
        $this->set(self::LINE, $line);

        return $this;
    }
}
