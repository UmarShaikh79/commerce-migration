<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Service;

/**
 * Remembers which cart is being placed from its approved purchase order.
 */
class PlacingState
{
    /** @var int */
    private int $quoteId = 0;

    /**
     * Set the placing state.
     *
     * @param int $quoteId Zero when done.
     * @return void
     */
    public function set(int $quoteId): void
    {
        $this->quoteId = $quoteId;
    }

    /**
     * Tells whether it is placing.
     *
     * @param int $quoteId
     * @return bool
     */
    public function isPlacing(int $quoteId): bool
    {
        return $quoteId !== 0 && $this->quoteId === $quoteId;
    }
}
