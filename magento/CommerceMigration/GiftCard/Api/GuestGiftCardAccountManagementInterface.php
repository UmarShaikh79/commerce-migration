<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Api;

use CommerceMigration\GiftCard\Api\Data\CartGiftCardsInterface;

/**
 * Gift cards on a guest cart by its masked id.
 *
 * @api
 */
interface GuestGiftCardAccountManagementInterface
{
    /**
     * Save by quote id.
     *
     * @param string $cartId
     * @param \CommerceMigration\GiftCard\Api\Data\CartGiftCardsInterface $giftCardAccountData
     * @return bool
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function saveByQuoteId(string $cartId, CartGiftCardsInterface $giftCardAccountData);

    /**
     * Get list by quote id.
     *
     * @param string $cartId
     * @return \CommerceMigration\GiftCard\Api\Data\CartGiftCardsInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getListByQuoteId(string $cartId);

    /**
     * Delete by quote id.
     *
     * @param string $cartId
     * @param string $giftCardCode
     * @return bool
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function deleteByQuoteId(string $cartId, $giftCardCode);

    /**
     * Check gift card.
     *
     * @param string $cartId
     * @param string $giftCardCode
     * @return float The balance in the currency of the cart.
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function checkGiftCard(string $cartId, $giftCardCode);
}
