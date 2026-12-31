<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\ViewModel;

use CommerceMigration\GiftCard\Model\ProductSettings;
use Magento\Catalog\Model\Product;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the buyer is asked for on a gift card.
 */
class ProductForm implements ArgumentInterface
{
    /** @var ProductSettings */
    private ProductSettings $settings;

    /** @var PriceCurrencyInterface */
    private PriceCurrencyInterface $currency;

    /**
     * Constructor.
     *
     * @param ProductSettings $settings
     * @param PriceCurrencyInterface $currency
     */
    public function __construct(ProductSettings $settings, PriceCurrencyInterface $currency)
    {
        $this->settings = $settings;
        $this->currency = $currency;
    }

    /**
     * Value in the base currency and label in the shown currency.
     *
     * @param Product $product
     * @return array<string, string>
     */
    public function amounts(Product $product): array
    {
        $amounts = [];
        foreach ($this->settings->amounts($product) as $amount) {
            $amounts[(string) $amount] = $this->currency->convertAndFormat($amount, false);
        }

        return $amounts;
    }

    /**
     * Tells whether it is open amount.
     *
     * @param Product $product
     * @return bool
     */
    public function isOpenAmount(Product $product): bool
    {
        return $this->settings->isOpenAmount($product);
    }

    /**
     * "from" and "to" of the open amount as text; empty when not limited.
     *
     * @param Product $product
     * @return array<string, string>
     */
    public function limits(Product $product): array
    {
        $format = function (float $amount): string {
            return $amount > 0 ? $this->currency->convertAndFormat($amount, false) : '';
        };

        return [
            'from' => $format($this->settings->openMinimum($product)),
            'to' => $format($this->settings->openMaximum($product)),
        ];
    }

    /**
     * Tells whether it is sent by email.
     *
     * @param Product $product
     * @return bool
     */
    public function isSentByEmail(Product $product): bool
    {
        return $this->settings->isSentByEmail($product);
    }

    /**
     * Tells whether it is message allowed.
     *
     * @param Product $product
     * @return bool
     */
    public function isMessageAllowed(Product $product): bool
    {
        return $this->settings->isMessageAllowed($product);
    }

    /**
     * Message max length.
     *
     * @return int
     */
    public function messageMaxLength(): int
    {
        return $this->settings->messageMaxLength();
    }
}
