<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Service;

use CommerceMigration\GiftWrapping\Model\Config;
use Magento\Catalog\Model\Product;

/**
 * What a product says about its own wrapping.
 */
class ProductWrapping
{
    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param Config $config
     */
    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    /**
     * The product's choice, else the shop setting.
     *
     * @param Product $product
     * @return bool
     */
    public function isAllowed(Product $product): bool
    {
        if ($product->isVirtual()) {
            return false;
        }

        $own = $product->getData('gift_wrapping_available');
        if ($own === null) {
            return $this->config->allowsItems();
        }

        if ($own === '') {
            return $this->config->allowsItems();
        }

        if ((int) $own === 2) {
            return $this->config->allowsItems();
        }

        return (bool) $own;
    }

    /**
     * The product's own wrapping price in the base currency, when it sets one.
     *
     * @param Product $product
     * @return float|null
     */
    public function price(Product $product): ?float
    {
        $price = (float) $product->getData('gift_wrapping_price');

        return $price > 0 ? $price : null;
    }
}
