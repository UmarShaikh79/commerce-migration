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
 * The proposed composer.json and what changed in it.
 */
final class ComposerProposal extends AbstractData
{
    private const JSON = 'json';
    private const REMOVED = 'removed';
    private const TO_RESOLVE = 'to_resolve';
    private const UNDECIDED = 'undecided';
    private const LEFT_OUT = 'left_out';
    private const PATCHES = 'patches';

    /**
     * @return string|null
     */
    public function getJson(): ?string
    {
        return $this->get(self::JSON);
    }

    /**
     * @param string $json
     * @return self
     */
    public function setJson(string $json): self
    {
        $this->set(self::JSON, $json);

        return $this;
    }

    /**
     * @return string[]|null
     */
    public function getRemoved(): ?array
    {
        return $this->get(self::REMOVED);
    }

    /**
     * @param string[] $removed
     * @return self
     */
    public function setRemoved(array $removed): self
    {
        $this->set(self::REMOVED, $removed);

        return $this;
    }

    /**
     * @return string[]|null
     */
    public function getToResolve(): ?array
    {
        return $this->get(self::TO_RESOLVE);
    }

    /**
     * @param string[] $toResolve
     * @return self
     */
    public function setToResolve(array $toResolve): self
    {
        $this->set(self::TO_RESOLVE, $toResolve);

        return $this;
    }

    /**
     * @return string[]|null
     */
    public function getUndecided(): ?array
    {
        return $this->get(self::UNDECIDED);
    }

    /**
     * @param string[] $undecided
     * @return self
     */
    public function setUndecided(array $undecided): self
    {
        $this->set(self::UNDECIDED, $undecided);

        return $this;
    }

    /**
     * @return string[]|null
     */
    public function getLeftOut(): ?array
    {
        return $this->get(self::LEFT_OUT);
    }

    /**
     * @param string[] $leftOut
     * @return self
     */
    public function setLeftOut(array $leftOut): self
    {
        $this->set(self::LEFT_OUT, $leftOut);

        return $this;
    }

    /**
     * @return string[]|null What happens to each patch of the old project.
     */
    public function getPatches(): ?array
    {
        return $this->get(self::PATCHES);
    }

    /**
     * @param string[] $patches
     * @return self
     */
    public function setPatches(array $patches): self
    {
        $this->set(self::PATCHES, $patches);

        return $this;
    }
}
