<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use CommerceMigration\GiftCard\Api\Data\AccountInterface;
use CommerceMigration\GiftCard\Exception\BalanceException;
use CommerceMigration\GiftCard\Model\Account;
use CommerceMigration\GiftCard\Model\Product\Type\GiftCard;
use CommerceMigration\GiftCard\Model\ResourceModel\Account as AccountResource;
use CommerceMigration\GiftCard\Model\ResourceModel\SoldCards;
use Magento\Sales\Model\Order\Item;

/**
 * Takes sold cards back when their line is refunded or cancelled. A card already spent from stays.
 */
class SoldCardService
{
    private const RETURNED = 'giftcard_returned_codes';

    /** @var SoldCards */
    private SoldCards $soldCards;

    /** @var AccountReader */
    private AccountReader $reader;

    /** @var AccountResource */
    private AccountResource $accounts;

    /**
     * Constructor.
     *
     * @param SoldCards $soldCards
     * @param AccountReader $reader
     * @param AccountResource $accounts
     */
    public function __construct(SoldCards $soldCards, AccountReader $reader, AccountResource $accounts)
    {
        $this->soldCards = $soldCards;
        $this->reader = $reader;
        $this->accounts = $accounts;
    }

    /**
     * Assert can return.
     *
     * @param Item $item
     * @param int $qty units being refunded
     * @return void
     * @throws BalanceException when too many of the line's cards were spent from
     */
    public function assertCanReturn(Item $item, int $qty): void
    {
        $options = (array) $item->getProductOptions();
        $codes = (array) ($options[GiftCard::CREATED] ?? []);
        if ($codes === []) {
            return;
        }

        $returned = (array) ($options[self::RETURNED] ?? []);
        $notMade = max(0, (int) $item->getQtyOrdered() - count($codes));
        $unused = $this->unused(array_diff($codes, $returned), $this->amount($options, $item));
        if ($qty > count($unused) + $notMade) {
            throw new BalanceException(
                __('A gift card from "%1" was already used and cannot be refunded.', $item->getName())
            );
        }
    }

    /**
     * Switch off up to this many unused cards of the line.
     *
     * @param Item $item
     * @param int $qty
     * @return void
     */
    public function takeBack(Item $item, int $qty): void
    {
        $options = $this->soldCards->lock((int) $item->getId());
        $codes = (array) ($options[GiftCard::CREATED] ?? []);
        $returned = (array) ($options[self::RETURNED] ?? []);
        $unused = $this->unused(array_diff($codes, $returned), $this->amount($options, $item));
        foreach (array_slice($unused, 0, max(0, $qty), true) as $code => $account) {
            $account->setData('status', AccountInterface::STATUS_DISABLED);
            $account->unsetData('balance');
            $account->unsetData('state');
            $this->accounts->save($account);
            $returned[] = (string) $code;
        }

        $options[self::RETURNED] = $returned;
        $this->soldCards->save((int) $item->getId(), $options);
        $item->setProductOptions($options);
    }

    /**
     * Lines sold by Commerce keep no amount of their own; the price paid for one card is the amount.
     *
     * @param array<string,mixed> $options
     * @param Item $item
     * @return float
     */
    private function amount(array $options, Item $item): float
    {
        return (float) ($options[GiftCard::AMOUNT] ?? $item->getBasePrice());
    }

    /**
     * Unused the sold card service.
     *
     * @param string[] $codes
     * @param float $amount
     * @return array<string, Account>
     */
    private function unused(array $codes, float $amount): array
    {
        $unused = [];
        foreach ($codes as $code) {
            $account = $this->reader->findByCode((string) $code);
            if ($account === null) {
                continue;
            }

            if ($account->getStatus() !== AccountInterface::STATUS_ENABLED) {
                continue;
            }

            if (abs($account->getBalance() - $amount) < 0.001) {
                $unused[(string) $code] = $account;
            }
        }

        return $unused;
    }
}
