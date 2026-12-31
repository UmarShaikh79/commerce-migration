<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\UnlinkedWebsite\Model;

/**
 * Whether configurable option prices are being indexed right now.
 */
class IndexingState
{
    /** @var bool */
    private bool $active = false;

    /**
     * Tells whether it is active.
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->active;
    }

    /**
     * Set active.
     *
     * @param bool $active
     * @return void
     */
    public function setActive(bool $active): void
    {
        $this->active = $active;
    }
}
