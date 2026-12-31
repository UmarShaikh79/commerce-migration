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
 * Which of our modules stands in for which Commerce module.
 */
final class Replacements extends AbstractData
{
    private const REPLACES = 'replaces';
    private const NEEDS = 'needs';

    /**
     * @return array<string, string[]>
     */
    public function getReplaces(): array
    {
        return $this->get(self::REPLACES) ?? [];
    }

    /**
     * @param array<string, string[]> $replaces
     * @return self
     */
    public function setReplaces(array $replaces): self
    {
        $this->set(self::REPLACES, $replaces);

        return $this;
    }

    /**
     * @return array<string, string[]>
     */
    public function getNeeds(): array
    {
        return $this->get(self::NEEDS) ?? [];
    }

    /**
     * @param array<string, string[]> $needs
     * @return self
     */
    public function setNeeds(array $needs): self
    {
        $this->set(self::NEEDS, $needs);

        return $this;
    }
}
