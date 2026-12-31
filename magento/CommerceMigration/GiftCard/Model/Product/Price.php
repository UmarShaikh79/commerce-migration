<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Product;

use CommerceMigration\GiftCard\Model\Product\Type\GiftCard;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Type\Price as CatalogPrice;

/**
 * A card costs the amount chosen; until one is chosen, the lowest it can be.
 */
class Price extends CatalogPrice
{
    /**
     * Get price.
     *
     * @param Product $product
     * @return float
     */
    public function getPrice($product)
    {
        $option = $product->getCustomOption(GiftCard::AMOUNT);
        if ($option) {
            return (float) $option->getValue();
        }

        $lowest = $product->getData('minimal_price') ?? $product->getData('final_price');

        return (float) ($lowest ?? $this->lowest($product));
    }

    /**
     * No special, tier or group price applies to money put on a card.
     *
     * @param int|float|null $qty
     * @param Product $product
     * @return float
     */
    public function getFinalPrice($qty, $product)
    {
        $price = (float) $this->getPrice($product);
        $product->setFinalPrice($price);

        return $price;
    }

    /**
     * Lowest the price.
     *
     * @param Product $product
     * @return float
     */
    private function lowest(Product $product): float
    {
        $prices = [];
        foreach ((array) $product->getData('giftcard_amounts') as $row) {
            $prices[] = (float) ($row['value'] ?? 0);
        }

        if ($product->getData('allow_open_amount')) {
            if ((float) $product->getData('open_amount_min') > 0) {
                $prices[] = (float) $product->getData('open_amount_min');
            }
        }

        return $prices === [] ? 0.0 : min($prices);
    }
}
