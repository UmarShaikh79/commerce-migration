<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Data;

/**
 * A cart line the shopper may have wrapped.
 */
class ItemChoice
{
    /** @var int */
    public int $itemId = 0;

    /** @var string */
    public string $name = '';

    /** @var int */
    public int $wrappingId = 0;

    /** @var float|null Price of the line's own wrapping per unit, when the product sets one. */
    public ?float $price = null;
}
