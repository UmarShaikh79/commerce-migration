<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Data;

/**
 * A wished product of a registry.
 */
class Item
{
    /** @var int */
    public int $id = 0;

    /** @var int */
    public int $registryId = 0;

    /** @var int */
    public int $productId = 0;

    /** @var float */
    public float $qty = 1.0;

    /** @var float */
    public float $fulfilled = 0.0;

    /** @var string */
    public string $note = '';

    /** @var array<string, mixed> The options chosen, as the cart takes them. */
    public array $buyRequest = [];

    /**
     * How many are still wished.
     *
     * @return float
     */
    public function remaining(): float
    {
        return max(0.0, $this->qty - $this->fulfilled);
    }
}
