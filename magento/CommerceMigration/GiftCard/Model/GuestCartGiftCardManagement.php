<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model;

use CommerceMigration\GiftCard\Api\Data\CartGiftCardsInterface;
use CommerceMigration\GiftCard\Api\GiftCardAccountManagementInterface;
use CommerceMigration\GiftCard\Api\GuestGiftCardAccountManagementInterface;
use Magento\Quote\Model\MaskedQuoteIdToQuoteIdInterface;

class GuestCartGiftCardManagement implements GuestGiftCardAccountManagementInterface
{
    /** @var GiftCardAccountManagementInterface */
    private GiftCardAccountManagementInterface $management;

    /** @var MaskedQuoteIdToQuoteIdInterface */
    private MaskedQuoteIdToQuoteIdInterface $maskedIds;

    /**
     * Constructor.
     *
     * @param GiftCardAccountManagementInterface $management
     * @param MaskedQuoteIdToQuoteIdInterface $maskedIds
     */
    public function __construct(
        GiftCardAccountManagementInterface $management,
        MaskedQuoteIdToQuoteIdInterface $maskedIds
    ) {
        $this->management = $management;
        $this->maskedIds = $maskedIds;
    }

    /**
     * @inheritdoc
     */
    public function saveByQuoteId(string $cartId, CartGiftCardsInterface $giftCardAccountData)
    {
        return $this->management->saveByQuoteId($this->maskedIds->execute($cartId), $giftCardAccountData);
    }

    /**
     * @inheritdoc
     */
    public function getListByQuoteId(string $cartId)
    {
        return $this->management->getListByQuoteId($this->maskedIds->execute($cartId));
    }

    /**
     * @inheritdoc
     */
    public function deleteByQuoteId(string $cartId, $giftCardCode)
    {
        return $this->management->deleteByQuoteId($this->maskedIds->execute($cartId), $giftCardCode);
    }

    /**
     * @inheritdoc
     */
    public function checkGiftCard(string $cartId, $giftCardCode)
    {
        return $this->management->checkGiftCard($this->maskedIds->execute($cartId), $giftCardCode);
    }
}
