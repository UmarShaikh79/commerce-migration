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
 * Gift cards on a cart by its number.
 *
 * @api
 */
interface GiftCardAccountManagementInterface
{
    /**
     * Save by quote id.
     *
     * @param int $cartId
     * @param \CommerceMigration\GiftCard\Api\Data\CartGiftCardsInterface $giftCardAccountData
     * @return bool
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function saveByQuoteId(int $cartId, CartGiftCardsInterface $giftCardAccountData);

    /**
     * Get list by quote id.
     *
     * @param int $cartId
     * @return \CommerceMigration\GiftCard\Api\Data\CartGiftCardsInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getListByQuoteId(int $cartId);

    /**
     * Delete by quote id.
     *
     * @param int $cartId
     * @param string $giftCardCode
     * @return bool
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function deleteByQuoteId(int $cartId, $giftCardCode);

    /**
     * Check gift card.
     *
     * @param int $cartId
     * @param string $giftCardCode
     * @return float The balance in the currency of the cart.
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function checkGiftCard(int $cartId, $giftCardCode);
}
