<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Service;

use CommerceMigration\SharedCatalog\Exception\CatalogException;
use Magento\Catalog\Api\Data\TierPriceInterface;
use Magento\Catalog\Api\Data\TierPriceInterfaceFactory;
use Magento\Catalog\Api\TierPriceStorageInterface;

/**
 * A catalog's own prices, kept as tier prices of its customer group.
 */
class PriceService
{
    /** @var CatalogFinder */
    private CatalogFinder $finder;

    /** @var CustomerGroupService */
    private CustomerGroupService $groups;

    /** @var TierPriceStorageInterface */
    private TierPriceStorageInterface $storage;

    /** @var TierPriceInterfaceFactory */
    private TierPriceInterfaceFactory $prices;

    /**
     * Constructor.
     *
     * @param CatalogFinder $finder
     * @param CustomerGroupService $groups
     * @param TierPriceStorageInterface $storage
     * @param TierPriceInterfaceFactory $prices
     */
    public function __construct(
        CatalogFinder $finder,
        CustomerGroupService $groups,
        TierPriceStorageInterface $storage,
        TierPriceInterfaceFactory $prices
    ) {
        $this->finder = $finder;
        $this->groups = $groups;
        $this->storage = $storage;
        $this->prices = $prices;
    }

    private const BATCH = 500;

    /**
     * Saves lines of "SKU,price" or "SKU,price,quantity". A price ending in % is a discount.
     *
     * @param int $catalogId
     * @param string $text
     * @return int How many lines were saved.
     * @throws CatalogException
     */
    public function import(int $catalogId, string $text): int
    {
        $groups = $this->finder->groups($this->finder->get($catalogId));
        $lines = array_filter(array_map('trim', preg_split('/\R/', $text) ?: []));
        if ($lines === []) {
            throw new CatalogException(__('Enter at least one line.'));
        }
        $prices = [];
        foreach ($lines as $line) {
            foreach ($groups as $groupId) {
                $prices[] = $this->price($line, $this->groups->code($groupId));
            }
        }
        $this->store($prices);

        return count($lines);
    }

    /**
     * Removes the prices these groups have for these products.
     *
     * @param int[] $groupIds
     * @param string[] $skus
     * @param bool $singleUnitOnly Leave the prices for larger quantities.
     * @return void
     */
    public function remove(array $groupIds, array $skus, bool $singleUnitOnly = true): void
    {
        foreach (array_chunk($skus, self::BATCH) as $batch) {
            $found = $this->pricesOf($groupIds, $batch);
            if ($singleUnitOnly) {
                $found = array_filter($found, static fn ($price) => (float) $price->getQuantity() === 1.0);
            }
            if ($found !== []) {
                $this->storage->delete(array_values($found));
            }
        }
    }

    /**
     * Gives other groups the prices one group has for these products.
     *
     * @param int $fromGroup
     * @param int[] $toGroups
     * @param string[] $skus
     * @return void
     */
    public function copy(int $fromGroup, array $toGroups, array $skus): void
    {
        foreach (array_chunk($skus, self::BATCH) as $batch) {
            $copies = [];
            foreach ($this->pricesOf([$fromGroup], $batch) as $price) {
                foreach ($toGroups as $groupId) {
                    $copy = clone $price;
                    $copy->setCustomerGroup($this->groups->code($groupId));
                    $copies[] = $copy;
                }
            }
            if ($copies !== []) {
                $this->store($copies);
            }
        }
    }

    /**
     * Prices of.
     *
     * @param int[] $groupIds
     * @param string[] $skus
     * @return TierPriceInterface[]
     */
    private function pricesOf(array $groupIds, array $skus): array
    {
        $codes = array_map(fn (int $groupId) => mb_strtolower($this->groups->code($groupId)), $groupIds);

        return array_filter(
            $this->storage->get($skus),
            static fn ($price) => in_array(mb_strtolower((string) $price->getCustomerGroup()), $codes, true)
        );
    }

    /**
     * Store the price service.
     *
     * @param TierPriceInterface[] $prices
     * @return void
     * @throws CatalogException
     */
    private function store(array $prices): void
    {
        $failed = $this->storage->update($prices);
        if ($failed === []) {
            return;
        }
        $first = reset($failed);

        throw new CatalogException(__($first->getMessage(), $first->getParameters()));
    }

    /**
     * One line as a price.
     *
     * @param string $line
     * @param string $group
     * @return TierPriceInterface
     * @throws CatalogException
     */
    private function price(string $line, string $group): TierPriceInterface
    {
        $parts = array_map('trim', str_getcsv($line, ',', '"', ''));
        $amount = rtrim($parts[1] ?? '', '%');
        $quantity = $parts[2] ?? '1';
        if (count($parts) > 3) {
            throw new CatalogException(__('This line is not "SKU,price" or "SKU,price,quantity": %1', $line));
        }

        if ($parts[0] === '') {
            throw new CatalogException(__('This line is not "SKU,price" or "SKU,price,quantity": %1', $line));
        }

        if (!is_numeric($amount)) {
            throw new CatalogException(__('This line is not "SKU,price" or "SKU,price,quantity": %1', $line));
        }

        if ((float) $amount <= 0) {
            throw new CatalogException(__('This line is not "SKU,price" or "SKU,price,quantity": %1', $line));
        }
        if (!is_numeric($quantity)) {
            throw new CatalogException(__('This line has no usable quantity: %1', $line));
        }

        if ((float) $quantity <= 0) {
            throw new CatalogException(__('This line has no usable quantity: %1', $line));
        }
        $isDiscount = str_ends_with($parts[1], '%');
        $price = $this->prices->create();
        $price->setSku($parts[0]);
        $price->setPrice((float) $amount);
        $price->setPriceType(
            $isDiscount ? TierPriceInterface::PRICE_TYPE_DISCOUNT : TierPriceInterface::PRICE_TYPE_FIXED
        );
        $price->setWebsiteId(0);
        $price->setCustomerGroup($group);
        $price->setQuantity((float) $quantity);

        return $price;
    }
}
