<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Data;

use Magento\Framework\DataObject;

/**
 * What an administrator entered for a gift card.
 */
class AccountInput extends DataObject
{
    /**
     * Zero for a new card.
     *
     * @return int
     */
    public function getAccountId(): int
    {
        return (int) $this->getData('account_id');
    }

    /**
     * Get status.
     *
     * @return int
     */
    public function getStatus(): int
    {
        return (int) $this->getData('status');
    }

    /**
     * Is redeemable.
     *
     * @return bool
     */
    public function isRedeemable(): bool
    {
        return (bool) $this->getData('is_redeemable');
    }

    /**
     * Get website id.
     *
     * @return int
     */
    public function getWebsiteId(): int
    {
        return (int) $this->getData('website_id');
    }

    /**
     * Null when nothing usable was entered.
     *
     * @return float|null
     */
    public function getBalance(): ?float
    {
        return $this->getData('balance');
    }

    /**
     * Y-m-d, or null for a card that never expires.
     *
     * @return string|null
     */
    public function getDateExpires(): ?string
    {
        return $this->getData('date_expires');
    }
}
