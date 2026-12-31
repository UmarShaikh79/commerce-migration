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
 * One gift card on a cart or an order, and how much of it is used there.
 */
class AppliedCard extends DataObject
{
    /**
     * Get account id.
     *
     * @return int
     */
    public function getAccountId(): int
    {
        return (int) $this->getData('account_id');
    }

    /**
     * Get code.
     *
     * @return string
     */
    public function getCode(): string
    {
        return (string) $this->getData('code');
    }

    /**
     * Amount in the currency of the cart or order.
     *
     * @return float
     */
    public function getAmount(): float
    {
        return (float) $this->getData('amount');
    }

    /**
     * Amount in the website's base currency, which is what the card's balance is in.
     *
     * @return float
     */
    public function getBaseAmount(): float
    {
        return (float) $this->getData('base_amount');
    }

    /**
     * How much of the base amount has gone back to the card.
     *
     * @return float
     */
    public function getReturned(): float
    {
        return (float) $this->getData('returned');
    }
}
