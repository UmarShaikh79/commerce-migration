<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Security;

use CommerceMigration\Data\AbstractData;

/**
 * What one security patch file means for the new store.
 */
final class PatchResult extends AbstractData
{
    public const APPLIED = 'applied';
    public const MISSING = 'missing';
    public const DOES_NOT_FIT = 'does not fit';
    public const NOT_INSTALLED = 'not installed';

    private const NAME = 'name';
    private const STATE = 'state';
    private const REASON = 'reason';

    /**
     * @return string
     */
    public function getName(): string
    {
        return (string) $this->get(self::NAME);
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
     * @return string
     */
    public function getState(): string
    {
        return (string) $this->get(self::STATE);
    }

    /**
     * @param string $state
     * @return self
     */
    public function setState(string $state): self
    {
        $this->set(self::STATE, $state);

        return $this;
    }

    /**
     * Why it does not fit, empty otherwise.
     *
     * @return string
     */
    public function getReason(): string
    {
        return (string) $this->get(self::REASON);
    }

    /**
     * @param string $reason
     * @return self
     */
    public function setReason(string $reason): self
    {
        $this->set(self::REASON, $reason);

        return $this;
    }

    /**
     * Whether the store is safe as far as this patch goes.
     *
     * @return bool
     */
    public function isSettled(): bool
    {
        return in_array($this->getState(), [self::APPLIED, self::NOT_INSTALLED], true);
    }
}
