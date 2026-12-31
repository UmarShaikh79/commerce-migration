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
 * A name the copied code asks for that the new project does not have.
 */
final class Reference extends AbstractData
{
    private const NAME = 'name';
    private const REPLACEMENTS = 'replacements';
    private const LOCATIONS = 'locations';

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->get(self::NAME) ?? '';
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
     * @return string[]
     */
    public function getReplacements(): array
    {
        return $this->get(self::REPLACEMENTS) ?? [];
    }

    /**
     * @param string[] $replacements
     * @return self
     */
    public function setReplacements(array $replacements): self
    {
        $this->set(self::REPLACEMENTS, $replacements);

        return $this;
    }

    /**
     * @return string[]
     */
    public function getLocations(): array
    {
        return $this->get(self::LOCATIONS) ?? [];
    }

    /**
     * @param string[] $locations
     * @return self
     */
    public function setLocations(array $locations): self
    {
        $this->set(self::LOCATIONS, $locations);

        return $this;
    }
}
