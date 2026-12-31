<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Assess;

use CommerceMigration\Data\AbstractData;

/**
 * One fact about what the database holds or has used.
 */
final class UsageItem extends AbstractData
{
    private const SECTION = 'section';
    private const NAME = 'name';
    private const VALUE = 'value';

    /**
     * @return string|null
     */
    public function getSection(): ?string
    {
        return $this->get(self::SECTION);
    }

    /**
     * @param string $section
     * @return self
     */
    public function setSection(string $section): self
    {
        $this->set(self::SECTION, $section);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getName(): ?string
    {
        return $this->get(self::NAME);
    }

    /**
     * @param string $name
     * @return self
     */
    public function setName(string $name): self
    {
        $this->set(self::NAME, $name);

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
     * @param string $value
     * @return self
     */
    public function setValue(string $value): self
    {
        $this->set(self::VALUE, $value);

        return $this;
    }
}
