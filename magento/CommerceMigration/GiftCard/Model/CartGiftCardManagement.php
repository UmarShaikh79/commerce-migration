<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model;

use CommerceMigration\GiftCard\Api\Data\CartGiftCardsInterface;
use CommerceMigration\GiftCard\Api\Data\CartGiftCardsInterfaceFactory;
use CommerceMigration\GiftCard\Api\GiftCardAccountManagementInterface;
use CommerceMigration\GiftCard\Exception\BalanceException;
use CommerceMigration\GiftCard\Mapper\CardListMapper;
use CommerceMigration\GiftCard\Service\AccountReader;
use CommerceMigration\GiftCard\Service\CardByCode;
use CommerceMigration\GiftCard\Service\CartService;
use CommerceMigration\GiftCard\Service\CodeAttemptGuard;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Store\Model\StoreManagerInterface;

class CartGiftCardManagement implements GiftCardAccountManagementInterface
{
    /** @var CartRepositoryInterface */
    private CartRepositoryInterface $carts;

    /** @var CartService */
    private CartService $cartService;

    /** @var CardByCode */
    private CardByCode $cardByCode;

    /** @var CardListMapper */
    private CardListMapper $listMapper;

    /** @var CartGiftCardsInterfaceFactory */
    private CartGiftCardsInterfaceFactory $factory;

    /** @var AccountReader */
    private AccountReader $reader;

    /** @var CodeAttemptGuard */
    private CodeAttemptGuard $guard;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /** @var PriceCurrencyInterface */
    private PriceCurrencyInterface $currency;

    /**
     * Constructor.
     *
     * @param CartRepositoryInterface $carts
     * @param CartService $cartService
     * @param CardByCode $cardByCode
     * @param CardListMapper $listMapper
     * @param CartGiftCardsInterfaceFactory $factory
     * @param AccountReader $reader
     * @param CodeAttemptGuard $guard
     * @param StoreManagerInterface $stores
     * @param PriceCurrencyInterface $currency
     */
    public function __construct(
        CartRepositoryInterface $carts,
        CartService $cartService,
        CardByCode $cardByCode,
        CardListMapper $listMapper,
        CartGiftCardsInterfaceFactory $factory,
        AccountReader $reader,
        CodeAttemptGuard $guard,
        StoreManagerInterface $stores,
        PriceCurrencyInterface $currency
    ) {
        $this->carts = $carts;
        $this->cartService = $cartService;
        $this->cardByCode = $cardByCode;
        $this->listMapper = $listMapper;
        $this->factory = $factory;
        $this->reader = $reader;
        $this->guard = $guard;
        $this->stores = $stores;
        $this->currency = $currency;
    }

    /**
     * @inheritdoc
     */
    public function saveByQuoteId(int $cartId, CartGiftCardsInterface $giftCardAccountData)
    {
        $codes = $giftCardAccountData->getGiftCards();
        $code = trim((string) reset($codes));
        if ($code === '') {
            throw new BalanceException(__('Enter a gift card code.'));
        }

        $cart = $this->carts->getActive($cartId);
        $this->guard->run(function () use ($cart, $code): void {
            $this->cartService->apply($cart, $code);
        });

        return true;
    }

    /**
     * @inheritdoc
     */
    public function getListByQuoteId(int $cartId)
    {
        $cart = $this->carts->getActive($cartId);
        $codes = [];
        foreach ($this->listMapper->read($cart->getData('gift_cards')) as $card) {
            $codes[] = $card->getCode();
        }

        $list = $this->factory->create();
        $list->setGiftCards($codes);
        $list->setGiftCardsAmount((float) $cart->getData('gift_cards_amount'));
        $list->setBaseGiftCardsAmount((float) $cart->getData('base_gift_cards_amount'));
        $list->setGiftCardsAmountUsed((float) $cart->getData('gift_cards_amount_used'));
        $list->setBaseGiftCardsAmountUsed((float) $cart->getData('base_gift_cards_amount_used'));

        return $list;
    }

    /**
     * @inheritdoc
     */
    public function deleteByQuoteId(int $cartId, $giftCardCode)
    {
        $this->cardByCode->remove($this->carts->getActive($cartId), (string) $giftCardCode);

        return true;
    }

    /**
     * @inheritdoc
     */
    public function checkGiftCard(int $cartId, $giftCardCode)
    {
        $cart = $this->carts->getActive($cartId);

        return $this->guard->run(function () use ($cart, $giftCardCode): float {
            $account = $this->reader->findByCode(trim((string) $giftCardCode));
            $websiteId = (int) $this->stores->getStore($cart->getStoreId())->getWebsiteId();
            if ($account === null) {
                // answered as "not found", which API clients of the original store expect
                throw new NoSuchEntityException(__('The gift card code is either incorrect or expired.'));
            }

            if ($this->reader->problem($account, $websiteId) !== '') {
                // answered as "not found", which API clients of the original store expect
                throw new NoSuchEntityException(__('The gift card code is either incorrect or expired.'));
            }

            return (float) $this->currency->convert(
                $account->getBalance(),
                $cart->getStoreId(),
                $cart->getQuoteCurrencyCode()
            );
        });
    }
}
