<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Data;

/**
 * What an approval rule looks at, and what an approval was given for.
 */
class Cart
{
    /** @var float */
    private float $grandTotal;

    /** @var int */
    private int $skuCount;

    /** @var float */
    private float $shipping;

    /** @var string */
    private string $currency;

    /**
     * Constructor.
     *
     * @param float $grandTotal
     * @param int $skuCount
     * @param float $shipping
     * @param string $currency
     */
    public function __construct(float $grandTotal, int $skuCount = 0, float $shipping = 0.0, string $currency = '')
    {
        $this->grandTotal = $grandTotal;
        $this->skuCount = $skuCount;
        $this->shipping = $shipping;
        $this->currency = $currency;
    }

    /**
     * The grand total.
     *
     * @return float
     */
    public function getGrandTotal(): float
    {
        return $this->grandTotal;
    }

    /**
     * The number of different products.
     *
     * @return int
     */
    public function getSkuCount(): int
    {
        return $this->skuCount;
    }

    /**
     * The shipping cost.
     *
     * @return float
     */
    public function getShipping(): float
    {
        return $this->shipping;
    }

    /**
     * Get currency.
     *
     * @return string
     */
    public function getCurrency(): string
    {
        return $this->currency;
    }
}
