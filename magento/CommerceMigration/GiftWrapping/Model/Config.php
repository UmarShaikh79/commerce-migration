<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The settings, under Commerce's paths.
 */
class Config
{
    /** Price display choices. */
    public const EXCLUDING_TAX = 1;

    public const INCLUDING_TAX = 2;

    public const BOTH = 3;

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /**
     * Constructor.
     *
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Whether a whole order may be wrapped.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function allowsOrder(?int $storeId = null): bool
    {
        return $this->flag('sales/gift_options/wrapping_allow_order', $storeId);
    }

    /**
     * Whether single lines may be wrapped, unless the product says otherwise.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function allowsItems(?int $storeId = null): bool
    {
        return $this->flag('sales/gift_options/wrapping_allow_items', $storeId);
    }

    /**
     * Whether a gift receipt may be asked for.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function allowsGiftReceipt(?int $storeId = null): bool
    {
        return $this->flag('sales/gift_options/allow_gift_receipt', $storeId);
    }

    /**
     * Whether a printed card may be added.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function allowsPrintedCard(?int $storeId = null): bool
    {
        return $this->flag('sales/gift_options/allow_printed_card', $storeId);
    }

    /**
     * Price of the printed card in the base currency.
     *
     * @param int|null $storeId
     * @return float
     */
    public function cardPrice(?int $storeId = null): float
    {
        return (float) $this->value('sales/gift_options/printed_card_price', $storeId);
    }

    /**
     * Tax class of wrapping and cards.
     *
     * @param int|null $storeId
     * @return int
     */
    public function taxClassId(?int $storeId = null): int
    {
        return (int) $this->value('tax/classes/wrapping_tax_class', $storeId);
    }

    /**
     * How prices show.
     *
     * @param string $place "cart_display" or "sales_display".
     * @param string $what "gift_wrapping" or "printed_card".
     * @param int|null $storeId
     * @return int
     */
    public function display(string $place, string $what, ?int $storeId = null): int
    {
        return (int) $this->value('tax/' . $place . '/' . $what, $storeId) ?: self::EXCLUDING_TAX;
    }

    /**
     * A yes or no setting.
     *
     * @param string $path
     * @param int|null $storeId
     * @return bool
     */
    private function flag(string $path, ?int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag($path, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * A setting.
     *
     * @param string $path
     * @param int|null $storeId
     * @return mixed
     */
    private function value(string $path, ?int $storeId)
    {
        return $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
