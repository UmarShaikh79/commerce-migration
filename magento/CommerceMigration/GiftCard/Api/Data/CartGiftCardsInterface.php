<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Api\Data;

/**
 * Gift cards of a cart, as the cart API sends and takes them.
 *
 * @api
 */
interface CartGiftCardsInterface
{
    /**
     * Get gift cards.
     *
     * @return string[]
     */
    public function getGiftCards();

    /**
     * Set gift cards.
     *
     * @param string[] $cards
     * @return $this
     */
    public function setGiftCards(array $cards);

    /**
     * Get gift cards amount.
     *
     * @return float
     */
    public function getGiftCardsAmount();

    /**
     * Set gift cards amount.
     *
     * @param float $amount
     * @return $this
     */
    public function setGiftCardsAmount($amount);

    /**
     * Get base gift cards amount.
     *
     * @return float
     */
    public function getBaseGiftCardsAmount();

    /**
     * Set base gift cards amount.
     *
     * @param float $amount
     * @return $this
     */
    public function setBaseGiftCardsAmount($amount);

    /**
     * Get gift cards amount used.
     *
     * @return float
     */
    public function getGiftCardsAmountUsed();

    /**
     * Set gift cards amount used.
     *
     * @param float $amount
     * @return $this
     */
    public function setGiftCardsAmountUsed($amount);

    /**
     * Get base gift cards amount used.
     *
     * @return float
     */
    public function getBaseGiftCardsAmountUsed();

    /**
     * Set base gift cards amount used.
     *
     * @param float $amount
     * @return $this
     */
    public function setBaseGiftCardsAmountUsed($amount);
}
