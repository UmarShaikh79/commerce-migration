<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Data;

/**
 * The offer the store puts on a quote.
 */
class Terms
{
    /** @var int */
    private int $type;

    /** @var float */
    private float $value;

    /** @var string */
    private string $expires;

    /** @var float|null */
    private ?float $shipping;

    /**
     * Constructor.
     *
     * @param int $type Zero for no discount, else a kind of PriceCalculator.
     * @param float $value
     * @param string $expires A date as Y-m-d, or empty.
     * @param float|null $shipping The proposed shipping price, or null.
     */
    public function __construct(int $type = 0, float $value = 0.0, string $expires = '', ?float $shipping = null)
    {
        $this->type = $type;
        $this->value = $value;
        $this->expires = $expires;
        $this->shipping = $shipping;
    }

    /**
     * Get type.
     *
     * @return int
     */
    public function getType(): int
    {
        return $this->type;
    }

    /**
     * Get value.
     *
     * @return float
     */
    public function getValue(): float
    {
        return $this->value;
    }

    /**
     * Get expires.
     *
     * @return string
     */
    public function getExpires(): string
    {
        return $this->expires;
    }

    /**
     * Get shipping.
     *
     * @return float|null
     */
    public function getShipping(): ?float
    {
        return $this->shipping;
    }
}
