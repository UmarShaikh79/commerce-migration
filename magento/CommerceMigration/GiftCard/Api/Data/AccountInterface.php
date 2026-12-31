<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Api\Data;

/**
 * A gift card account. The numbers are the ones the stored rows use.
 */
interface AccountInterface
{
    public const STATUS_DISABLED = 0;

    public const STATUS_ENABLED = 1;

    public const STATE_AVAILABLE = 0;

    public const STATE_USED = 1;

    public const STATE_REDEEMED = 2;

    public const STATE_EXPIRED = 3;

    /**
     * Get code.
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * Get balance.
     *
     * @return float
     */
    public function getBalance(): float;

    /**
     * Get status.
     *
     * @return int
     */
    public function getStatus(): int;

    /**
     * Get state.
     *
     * @return int
     */
    public function getState(): int;

    /**
     * Get website id.
     *
     * @return int
     */
    public function getWebsiteId(): int;

    /**
     * The last day the card works, as Y-m-d, or null when it never expires.
     *
     * @return string|null
     */
    public function getDateExpires(): ?string;
}
