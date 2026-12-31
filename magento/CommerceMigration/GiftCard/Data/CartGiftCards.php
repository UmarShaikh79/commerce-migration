<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Data;

use CommerceMigration\GiftCard\Api\Data\CartGiftCardsInterface;
use Magento\Framework\DataObject;

class CartGiftCards extends DataObject implements CartGiftCardsInterface
{
    /**
     * @inheritdoc
     */
    public function getGiftCards()
    {
        return (array) $this->getData('gift_cards');
    }

    /**
     * @inheritdoc
     */
    public function setGiftCards(array $cards)
    {
        return $this->setData('gift_cards', $cards);
    }

    /**
     * @inheritdoc
     */
    public function getGiftCardsAmount()
    {
        return (float) $this->getData('gift_cards_amount');
    }

    /**
     * @inheritdoc
     */
    public function setGiftCardsAmount($amount)
    {
        return $this->setData('gift_cards_amount', $amount);
    }

    /**
     * @inheritdoc
     */
    public function getBaseGiftCardsAmount()
    {
        return (float) $this->getData('base_gift_cards_amount');
    }

    /**
     * @inheritdoc
     */
    public function setBaseGiftCardsAmount($amount)
    {
        return $this->setData('base_gift_cards_amount', $amount);
    }

    /**
     * @inheritdoc
     */
    public function getGiftCardsAmountUsed()
    {
        return (float) $this->getData('gift_cards_amount_used');
    }

    /**
     * @inheritdoc
     */
    public function setGiftCardsAmountUsed($amount)
    {
        return $this->setData('gift_cards_amount_used', $amount);
    }

    /**
     * @inheritdoc
     */
    public function getBaseGiftCardsAmountUsed()
    {
        return (float) $this->getData('base_gift_cards_amount_used');
    }

    /**
     * @inheritdoc
     */
    public function setBaseGiftCardsAmountUsed($amount)
    {
        return $this->setData('base_gift_cards_amount_used', $amount);
    }
}
