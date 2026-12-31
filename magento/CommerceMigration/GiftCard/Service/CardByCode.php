<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use CommerceMigration\GiftCard\Mapper\CardListMapper;
use CommerceMigration\GiftCard\Service\CartService;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;

/**
 * Takes a card off a cart by its code.
 */
class CardByCode
{
    /** @var \CommerceMigration\GiftCard\Mapper\CardListMapper */
    private CardListMapper $listMapper;

    /** @var \CommerceMigration\GiftCard\Service\CartService */
    private CartService $cartService;

    /**
     * Constructor.
     *
     * @param CardListMapper $listMapper
     * @param CartService $cartService
     */
    public function __construct(
        CardListMapper $listMapper,
        CartService $cartService
    ) {
        $this->listMapper = $listMapper;
        $this->cartService = $cartService;
    }

    /**
     * Remove the card by code.
     *
     * @param Quote $quote
     * @param string $code
     * @return void
     * @throws LocalizedException
     */
    public function remove(Quote $quote, string $code): void
    {
        foreach ($this->listMapper->read($quote->getData('gift_cards')) as $card) {
            if (strcasecmp($card->getCode(), trim($code)) === 0) {
                $this->cartService->remove($quote, $card->getAccountId());

                return;
            }
        }

        throw new LocalizedException(__('This gift card is not on the cart.'));
    }
}
