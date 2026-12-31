<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Safety;

use CommerceMigration\Data\AbstractData;

/**
 * A value the safety rules replace, with what it was.
 */
final class SettingChange extends AbstractData
{
    private const ENTRY = 'entry';
    private const VALUE = 'value';

    /**
     * @return SettingEntry|null
     */
    public function getEntry(): ?SettingEntry
    {
        return $this->get(self::ENTRY);
    }

    /**
     * @param SettingEntry|null $entry
     * @return self
     */
    public function setEntry(?SettingEntry $entry): self
    {
        $this->set(self::ENTRY, $entry);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getValue(): ?string
    {
        return $this->get(self::VALUE);
    }

    /**
     * @param string|null $value
     * @return self
     */
    public function setValue(?string $value): self
    {
        $this->set(self::VALUE, $value);

        return $this;
    }
}
