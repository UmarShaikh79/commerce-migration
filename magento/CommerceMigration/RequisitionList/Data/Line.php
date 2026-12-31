<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Data;

/**
 * One SKU and quantity to put in the cart or a list.
 */
class Line
{
    /** @var string */
    private string $sku;

    /** @var float */
    private float $qty;

    /** @var array<string, mixed> */
    private array $buyRequest;

    /**
     * Constructor.
     *
     * @param string $sku
     * @param float $qty
     * @param array<string,mixed> $buyRequest
     */
    public function __construct(string $sku = '', float $qty = 0.0, array $buyRequest = [])
    {
        $this->sku = $sku;
        $this->qty = $qty;
        $this->buyRequest = $buyRequest;
    }

    /**
     * Get the SKU.
     *
     * @return string
     */
    public function getSku(): string
    {
        return $this->sku;
    }

    /**
     * Get the quantity.
     *
     * @return float
     */
    public function getQty(): float
    {
        return $this->qty;
    }

    /**
     * The choices made on the product, without the quantity.
     *
     * @return array<string, mixed>
     */
    public function getBuyRequest(): array
    {
        return $this->buyRequest;
    }
}
