<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use CommerceMigration\GiftCard\Data\AppliedCardFactory;
use CommerceMigration\GiftCard\Mapper\CardListMapper;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Adds gift cards to a cart and takes them off.
 */
class CartService
{
    /** @var \CommerceMigration\GiftCard\Mapper\CardListMapper */
    private CardListMapper $listMapper;

    /** @var \CommerceMigration\GiftCard\Data\AppliedCardFactory */
    private AppliedCardFactory $cardFactory;

    /** @var \CommerceMigration\GiftCard\Service\AccountReader */
    private AccountReader $reader;

    /** @var \Magento\Quote\Api\CartRepositoryInterface */
    private CartRepositoryInterface $cartRepository;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param CardListMapper $listMapper
     * @param AppliedCardFactory $cardFactory
     * @param AccountReader $reader
     * @param CartRepositoryInterface $cartRepository
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        CardListMapper $listMapper,
        AppliedCardFactory $cardFactory,
        AccountReader $reader,
        CartRepositoryInterface $cartRepository,
        StoreManagerInterface $storeManager
    ) {
        $this->listMapper = $listMapper;
        $this->cardFactory = $cardFactory;
        $this->reader = $reader;
        $this->cartRepository = $cartRepository;
        $this->storeManager = $storeManager;
    }

    /**
     * Apply.
     *
     * @param Quote $quote
     * @param string $code
     * @return void
     * @throws LocalizedException
     */
    public function apply(Quote $quote, string $code): void
    {
        if (!$quote->getItemsCount()) {
            throw new LocalizedException(__('Add a product to the cart first.'));
        }

        $account = $this->reader->findByCode($code);
        if ($account === null) {
            throw new LocalizedException(__('This gift card code is not valid.'));
        }

        $websiteId = (int) $this->storeManager->getStore($quote->getStoreId())->getWebsiteId();
        $problem = $this->reader->problem($account, $websiteId);
        if ($problem !== '') {
            throw new LocalizedException(__($problem));
        }

        $cards = $this->listMapper->read($quote->getData('gift_cards'));
        foreach ($cards as $card) {
            if ($card->getAccountId() === (int) $account->getId()) {
                throw new LocalizedException(__('This gift card is already applied.'));
            }
        }

        $card = $this->cardFactory->create();
        $card->setData('account_id', (int) $account->getId());
        $card->setData('code', $account->getCode());
        $cards[] = $card;
        $this->save($quote, $cards);
    }

    /**
     * Remove.
     *
     * @param Quote $quote
     * @param int $accountId
     * @return void
     */
    public function remove(Quote $quote, int $accountId): void
    {
        $cards = array_filter(
            $this->listMapper->read($quote->getData('gift_cards')),
            static fn ($card): bool => $card->getAccountId() !== $accountId
        );
        $this->save($quote, array_values($cards));
    }

    /**
     * Remove by code.
     *
     * @param Quote $quote
     * @param string $code
     * @return void
     * @throws LocalizedException
     */
    public function removeByCode(Quote $quote, string $code): void
    {
        foreach ($this->listMapper->read($quote->getData('gift_cards')) as $card) {
            if (strcasecmp($card->getCode(), $code) === 0) {
                $this->remove($quote, $card->getAccountId());

                return;
            }
        }

        throw new LocalizedException(__('This gift card is not applied.'));
    }

    /**
     * Save.
     *
     * @param Quote $quote
     * @param \CommerceMigration\GiftCard\Data\AppliedCard[] $cards
     * @return void
     */
    private function save(Quote $quote, array $cards): void
    {
        $quote->setData('gift_cards', $this->listMapper->write($cards));
        $quote->getShippingAddress()->setCollectShippingRates(true);
        $quote->setTotalsCollectedFlag(false)->collectTotals();
        $this->cartRepository->save($quote);
    }
}
