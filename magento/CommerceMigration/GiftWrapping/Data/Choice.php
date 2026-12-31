<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Data;

/**
 * What the shopper ticked on the cart page.
 */
class Choice
{
    /** @var int */
    public int $orderWrappingId = 0;

    /** @var array<int, int> Cart line id to wrapping id. */
    public array $items = [];

    /** @var bool */
    public bool $giftReceipt = false;

    /** @var bool */
    public bool $printedCard = false;
}
