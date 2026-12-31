<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Service;

use CommerceMigration\GiftRegistry\Model\ResourceModel\Items;
use CommerceMigration\GiftRegistry\Model\ResourceModel\Registries;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;

/**
 * Lets a buyer send a gift to the registry's address without seeing it. Checkout gets a stand-in with
 * only what shipping rates need; the real address is filled in on the server when it is saved.
 */
class RegistryAddress
{
    /** First street line of the stand-in, followed by the wished item's id. */
    public const MARKER = 'Gift registry address #';

    /** @var Items */
    private Items $items;

    /** @var Registries */
    private Registries $registries;

    /**
     * Constructor.
     *
     * @param Items $items
     * @param Registries $registries
     */
    public function __construct(Items $items, Registries $registries)
    {
        $this->items = $items;
        $this->registries = $registries;
    }

    /**
     * One stand-in for each registry with a line in the cart.
     *
     * @param Quote $quote
     * @return array<int, array<string, mixed>>
     */
    public function standIns(Quote $quote): array
    {
        $standIns = [];
        foreach ($quote->getAllVisibleItems() as $line) {
            $found = $this->registryOf((int) $line->getData('giftregistry_item_id'));
            if ($found === null) {
                continue;
            }

            if (isset($standIns[$found->id])) {
                continue;
            }

            $person = $found->registrants[0] ?? null;
            $standIns[$found->id] = [
                'firstname' => $person === null ? (string) __('Registry') : $person->firstname,
                'lastname' => $person === null ? (string) __('Owner') : mb_substr($person->lastname, 0, 1) . '.',
                'street' => [self::MARKER . $line->getData('giftregistry_item_id')],
                'city' => $found->address['city'] ?? '',
                'country_id' => $found->address['country_id'] ?? '',
                'region_id' => $found->address['region_id'] ?? null,
                'region' => $found->address['region'] ?? '',
                'postcode' => $found->address['postcode'] ?? '',
                'telephone' => '000',
            ];
        }

        return array_values($standIns);
    }

    /**
     * Swaps a stand-in for the real address before the cart address is stored.
     *
     * @param Address $address
     * @return void
     */
    public function resolve(Address $address): void
    {
        $line = (string) $address->getStreetLine(1);
        if (strpos($line, self::MARKER) !== 0) {
            return;
        }

        if ($address->getAddressType() !== Address::TYPE_SHIPPING) {
            return;
        }

        $itemId = (int) substr($line, strlen(self::MARKER));
        $quote = $address->getQuote();
        $registry = $this->inCart($quote, $itemId) ? $this->registryOf($itemId) : null;
        if ($registry === null) {
            return;
        }

        $address->addData($registry->address + ['region' => null, 'region_id' => null, 'postcode' => null,
            'company' => null]);
        $address->setStreet(preg_split('/\R/', $registry->address['street'] ?? ''));
        // Never into the buyer's address book.
        $address->setCustomerId($quote->getCustomerId());
        $address->setCustomerAddressId(null);
        $address->setSaveInAddressBook(0);
        $address->setSameAsBilling(0);
        $address->setData('giftregistry_item_id', $itemId);
    }

    /**
     * A buyer pays with their own address, not the stand-in.
     *
     * @param Quote $quote
     * @return void
     * @throws LocalizedException
     */
    public function assertOwnBilling(Quote $quote): void
    {
        if (strpos((string) $quote->getBillingAddress()->getStreetLine(1), self::MARKER) === 0) {
            throw new LocalizedException(__('Please enter your own billing address.'));
        }
    }

    /**
     * Whether the cart really holds that wish.
     *
     * @param Quote $quote
     * @param int $itemId
     * @return bool
     */
    private function inCart(Quote $quote, int $itemId): bool
    {
        foreach ($quote->getAllVisibleItems() as $line) {
            if ((int) $line->getData('giftregistry_item_id') === $itemId) {
                return true;
            }
        }

        return false;
    }

    /**
     * The registry of a wished item.
     *
     * @param int $itemId
     * @return \CommerceMigration\GiftRegistry\Data\Registry|null
     */
    private function registryOf(int $itemId): ?\CommerceMigration\GiftRegistry\Data\Registry
    {
        $item = $itemId === 0 ? null : $this->items->find($itemId);
        $registry = $item === null ? null : $this->registries->find($item->registryId);

        return $registry === null || $registry->address === [] ? null : $registry;
    }
}
