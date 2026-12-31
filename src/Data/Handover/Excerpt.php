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
 * Lines of one file of the old store, as shown to the model.
 */
class Excerpt extends AbstractData
{
    private const FILE = 'file';
    private const LINES = 'lines';

    public function getFile(): string
    {
        return $this->get(self::FILE) ?? '';
    }

    public function setFile(string $file): self
    {
        $this->set(self::FILE, $file);

        return $this;
    }

    public function getLines(): array
    {
        return $this->get(self::LINES) ?? [];
    }

    public function setLines(array $lines): self
    {
        $this->set(self::LINES, $lines);

        return $this;
    }
}
