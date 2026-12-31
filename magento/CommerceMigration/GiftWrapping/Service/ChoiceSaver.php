<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Service;

use CommerceMigration\GiftWrapping\Data\Choice;
use CommerceMigration\GiftWrapping\Data\ItemChoice;
use CommerceMigration\GiftWrapping\Data\Wrapping;
use CommerceMigration\GiftWrapping\Exception\WrappingException;
use CommerceMigration\GiftWrapping\Model\Config;
use CommerceMigration\GiftWrapping\Model\ResourceModel\Wrappings;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;

/**
 * Puts the shopper's choice on the cart, taking only what the shop offers.
 */
class ChoiceSaver
{
    /** @var Wrappings */
    private Wrappings $wrappings;

    /** @var Config */
    private Config $config;

    /** @var ProductWrapping */
    private ProductWrapping $products;

    /** @var CartRepositoryInterface */
    private CartRepositoryInterface $carts;

    /**
     * Constructor.
     *
     * @param Wrappings $wrappings
     * @param Config $config
     * @param ProductWrapping $products
     * @param CartRepositoryInterface $carts
     */
    public function __construct(
        Wrappings $wrappings,
        Config $config,
        ProductWrapping $products,
        CartRepositoryInterface $carts
    ) {
        $this->wrappings = $wrappings;
        $this->config = $config;
        $this->products = $products;
        $this->carts = $carts;
    }

    /**
     * Wrappings the cart's website offers.
     *
     * @param Quote $quote
     * @return array<int, Wrapping>
     */
    public function offered(Quote $quote): array
    {
        $offered = [];
        $websiteId = (int) $quote->getStore()->getWebsiteId();
        foreach ($this->wrappings->available($websiteId, (int) $quote->getStoreId()) as $wrapping) {
            $offered[$wrapping->id] = $wrapping;
        }

        return $offered;
    }

    /**
     * Cart lines that may be wrapped.
     *
     * @param Quote $quote
     * @return ItemChoice[]
     */
    public function lines(Quote $quote): array
    {
        $lines = [];
        foreach ($quote->getAllVisibleItems() as $item) {
            if (!$this->products->isAllowed($item->getProduct())) {
                continue;
            }

            $line = new ItemChoice();
            $line->itemId = (int) $item->getId();
            $line->name = (string) $item->getName();
            $line->wrappingId = (int) $item->getData('gw_id');
            $line->price = $this->products->price($item->getProduct());
            $lines[] = $line;
        }

        return $lines;
    }

    /**
     * Stores the choice and totals the cart again.
     *
     * @param Quote $quote
     * @param Choice $choice
     * @return void
     * @throws WrappingException
     */
    public function save(Quote $quote, Choice $choice): void
    {
        $storeId = (int) $quote->getStoreId();
        $offered = $this->offered($quote);
        $orderId = $this->config->allowsOrder($storeId) ? $choice->orderWrappingId : 0;
        $this->assertOffered($orderId, $offered);
        $quote->setData('gw_id', $orderId ?: null);
        $receipt = $choice->giftReceipt && $this->config->allowsGiftReceipt($storeId);
        $quote->setData('gw_allow_gift_receipt', (int) $receipt);
        $card = $choice->printedCard && $this->config->allowsPrintedCard($storeId);
        $quote->setData('gw_add_card', (int) $card);
        foreach ($this->lines($quote) as $line) {
            $wrappingId = (int) ($choice->items[$line->itemId] ?? 0);
            $this->assertOffered($wrappingId, $offered);
            $quote->getItemById($line->itemId)->setData('gw_id', $wrappingId ?: null);
        }

        $quote->setTotalsCollectedFlag(false)->collectTotals();
        $this->carts->save($quote);
    }

    /**
     * Refuses a wrapping the shop does not offer.
     *
     * @param int $wrappingId
     * @param array<int,Wrapping> $offered
     * @return void
     * @throws WrappingException
     */
    private function assertOffered(int $wrappingId, array $offered): void
    {
        if ($wrappingId === 0) {
            return;
        }

        if (isset($offered[$wrappingId])) {
            return;
        }

        throw new WrappingException(__('That wrapping is not available.'));
    }
}
