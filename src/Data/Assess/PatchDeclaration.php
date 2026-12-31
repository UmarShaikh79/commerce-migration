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
 * One patch of the project and what it changes.
 */
final class PatchDeclaration extends AbstractData
{
    private const SOURCE = 'source';
    private const TARGETS = 'targets';

    /**
     * @return string|null
     */
    public function getSource(): ?string
    {
        return $this->get(self::SOURCE);
    }

    /**
     * @param string $source
     * @return self
     */
    public function setSource(string $source): self
    {
        $this->set(self::SOURCE, $source);

        return $this;
    }

    /**
     * @return string[]|null
     */
    public function getTargets(): ?array
    {
        return $this->get(self::TARGETS);
    }

    /**
     * @param string[] $targets
     * @return self
     */
    public function setTargets(array $targets): self
    {
        $this->set(self::TARGETS, $targets);

        return $this;
    }
}
