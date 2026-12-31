<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Quote\Total;

use CommerceMigration\GiftCard\Data\AppliedCard;
use CommerceMigration\GiftCard\Mapper\CardListMapper;
use CommerceMigration\GiftCard\Service\AccountReader;
use CommerceMigration\GiftCard\Service\CardAllocator;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Quote\Api\Data\ShippingAssignmentInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Address\Total;
use Magento\Quote\Model\Quote\Address\Total\AbstractTotal;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Takes the applied cards off what is left to pay. It only calculates: no balance changes here.
 */
class GiftCard extends AbstractTotal
{
    /** @var \CommerceMigration\GiftCard\Mapper\CardListMapper */
    private CardListMapper $listMapper;

    /** @var \CommerceMigration\GiftCard\Service\AccountReader */
    private AccountReader $reader;

    /** @var \CommerceMigration\GiftCard\Service\CardAllocator */
    private CardAllocator $allocator;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var \Magento\Framework\Pricing\PriceCurrencyInterface */
    private PriceCurrencyInterface $priceCurrency;

    /**
     * Constructor.
     *
     * @param CardListMapper $listMapper
     * @param AccountReader $reader
     * @param CardAllocator $allocator
     * @param StoreManagerInterface $storeManager
     * @param PriceCurrencyInterface $priceCurrency
     */
    public function __construct(
        CardListMapper $listMapper,
        AccountReader $reader,
        CardAllocator $allocator,
        StoreManagerInterface $storeManager,
        PriceCurrencyInterface $priceCurrency
    ) {
        $this->listMapper = $listMapper;
        $this->reader = $reader;
        $this->allocator = $allocator;
        $this->storeManager = $storeManager;
        $this->priceCurrency = $priceCurrency;
        $this->setCode('giftcardaccount');
    }

    /**
     * @inheritdoc
     */
    public function collect(Quote $quote, ShippingAssignmentInterface $shippingAssignment, Total $total)
    {
        parent::collect($quote, $shippingAssignment, $total);
        if (!$shippingAssignment->getItems()) {
            return $this;
        }

        $address = $shippingAssignment->getShipping()->getAddress();
        $applied = $this->listMapper->read($quote->getData('gift_cards'));
        $elsewhere = $this->usedElsewhere($quote, $address);
        $websiteId = (int) $this->storeManager->getStore($quote->getStoreId())->getWebsiteId();
        $applied = $this->refresh($quote, $applied);
        $available = [];
        foreach ($applied as $key => $card) {
            $account = $this->reader->get($card->getAccountId());
            $usable = $this->reader->problem($account, $websiteId) === '';
            $available[$key] = $usable ? $account->getBalance() - ($elsewhere[$card->getAccountId()] ?? 0.0) : 0.0;
        }

        $toPay = (float) array_sum($total->getAllBaseTotalAmounts());
        $used = $this->used($applied, $this->allocator->allocate($available, $toPay), $quote);
        $this->store($quote, $total, $used, (float) array_sum($elsewhere));

        return $this;
    }

    /**
     * @inheritdoc
     */
    public function fetch(Quote $quote, Total $total)
    {
        $amount = (float) $total->getData('gift_cards_amount');
        if ($amount <= 0) {
            return [];
        }

        $codes = [];
        foreach ($this->listMapper->read($total->getData('used_gift_cards')) as $card) {
            $codes[] = substr($card->getCode(), -4);
        }

        return [
            'code' => $this->getCode(),
            'title' => __('Gift Card (...%1)', implode(', ...', $codes)),
            'value' => -$amount,
        ];
    }

    /**
     * The cart keeps each card with its balance now, the smallest first.
     *
     * Cards that are gone, expired or empty leave it.
     *
     * @param Quote $quote
     * @param \CommerceMigration\GiftCard\Data\AppliedCard[] $applied
     * @return \CommerceMigration\GiftCard\Data\AppliedCard[]
     */
    private function refresh(Quote $quote, array $applied): array
    {
        $kept = [];
        foreach ($applied as $card) {
            $account = $this->reader->get($card->getAccountId());
            if ($account === null) {
                continue;
            }

            if ($account->getBalance() <= 0) {
                continue;
            }

            if ($this->reader->isExpired($account)) {
                continue;
            }

            $card->setData('base_amount', $account->getBalance());
            $card->setData(
                'amount',
                $this->priceCurrency->convertAndRound($account->getBalance(), $quote->getStoreId())
            );
            $kept[] = $card;
        }

        usort($kept, static fn ($first, $second): int => $first->getBaseAmount() <=> $second->getBaseAmount());
        $quote->setData('gift_cards', $this->listMapper->write($kept));

        return $kept;
    }

    /**
     * What other addresses of a split order already use of each card.
     *
     * @param Quote $quote
     * @param Address $current
     * @return array<int, float> Account id => base amount.
     */
    private function usedElsewhere(Quote $quote, $current): array
    {
        $used = [];
        foreach ($quote->getAllAddresses() as $address) {
            // totals are worked out address by address, so those after this one still hold the last pass
            if ($address === $current) {
                break;
            }

            if ($current->getId()) {
                if ($address->getId() === $current->getId()) {
                    break;
                }
            }

            foreach ($this->listMapper->read($address->getData('used_gift_cards')) as $card) {
                $used[$card->getAccountId()] = ($used[$card->getAccountId()] ?? 0.0) + $card->getBaseAmount();
            }
        }

        return $used;
    }

    /**
     * The cards that give something, with the amounts in both currencies.
     *
     * @param AppliedCard[] $applied
     * @param array $shares Base amount per applied card.
     * @param Quote $quote
     * @return AppliedCard[]
     */
    private function used(array $applied, array $shares, Quote $quote): array
    {
        $used = [];
        foreach ($applied as $key => $card) {
            if (($shares[$key] ?? 0.0) <= 0) {
                continue;
            }

            $card->setData('base_amount', $shares[$key]);
            $card->setData('amount', $this->priceCurrency->convertAndRound($shares[$key], $quote->getStoreId()));
            $used[] = $card;
        }

        return $used;
    }

    /**
     * Store.
     *
     * @param Quote $quote
     * @param Total $total
     * @param AppliedCard[] $used
     * @param float $baseElsewhere
     * @return void
     */
    private function store(Quote $quote, Total $total, array $used, float $baseElsewhere): void
    {
        $base = 0.0;
        $amount = 0.0;
        foreach ($used as $card) {
            $base += $card->getBaseAmount();
            $amount += $card->getAmount();
        }

        $list = $this->listMapper->write($used);
        $total->setTotalAmount($this->getCode(), -$amount);
        $total->setBaseTotalAmount($this->getCode(), -$base);
        $total->setData('gift_cards', $list);
        $total->setData('used_gift_cards', $list);
        $total->setData('gift_cards_amount', $amount);
        $total->setData('base_gift_cards_amount', $base);

        $quoteBase = $base + $baseElsewhere;
        $quoteAmount = $this->priceCurrency->convertAndRound($quoteBase, $quote->getStoreId());
        $quote->setData('gift_cards_amount', $quoteAmount);
        $quote->setData('base_gift_cards_amount', $quoteBase);
        $quote->setData('gift_cards_amount_used', $quoteAmount);
        $quote->setData('base_gift_cards_amount_used', $quoteBase);
    }
}
