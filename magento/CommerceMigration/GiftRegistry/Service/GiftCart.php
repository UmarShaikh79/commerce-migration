<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Service;

use CommerceMigration\GiftRegistry\Data\Registry;
use CommerceMigration\GiftRegistry\Exception\RegistryException;
use Magento\Framework\DataObject;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;

/**
 * A visitor buying from a registry. Each cart line remembers the wish it is for.
 */
class GiftCart
{
    /** @var ItemService */
    private ItemService $items;

    /** @var CartRepositoryInterface */
    private CartRepositoryInterface $carts;

    /**
     * Constructor.
     *
     * @param ItemService $items
     * @param CartRepositoryInterface $carts
     */
    public function __construct(ItemService $items, CartRepositoryInterface $carts)
    {
        $this->items = $items;
        $this->carts = $carts;
    }

    /**
     * Puts the asked quantities in the cart, never more than still wished.
     *
     * @param Quote $quote
     * @param Registry $registry
     * @param array<int,mixed> $quantities By item id.
     * @return string[] Notices to show.
     * @throws RegistryException
     */
    public function add(Quote $quote, Registry $registry, array $quantities): array
    {
        $notices = [];
        $added = 0;
        foreach ($this->items->all($registry) as $item) {
            $asked = (float) ($quantities[$item->id] ?? 0);
            $product = $asked > 0 ? $this->items->product($item) : null;
            if ($product === null) {
                continue;
            }

            if ($item->remaining() <= 0) {
                continue;
            }

            if (!$product->isSalable()) {
                continue;
            }

            $qty = min($asked, $item->remaining());
            if ($qty < $asked) {
                $notices[] = (string) __('Only %1 of "%2" are still wished.', $qty, $product->getName());
            }

            foreach ($quote->getAllVisibleItems() as $line) {
                if ((int) $line->getData('giftregistry_item_id') === $item->id) {
                    $quote->removeItem($line->getId());
                }
            }

            $product->setData('giftregistry_item_id', $item->id);
            $product->addCustomOption('giftregistry_item_id', $item->id);
            $result = $quote->addProduct($product, new DataObject(['qty' => $qty] + $item->buyRequest));
            if (is_string($result)) {
                $notices[] = $result;
                continue;
            }

            $result->setData('giftregistry_item_id', $item->id);
            $added++;
        }

        if ($added === 0) {
            throw new RegistryException(__('Enter the quantity of items to add to cart.'));
        }

        $quote->setTotalsCollectedFlag(false)->collectTotals();
        $this->carts->save($quote);

        return $notices;
    }
}
