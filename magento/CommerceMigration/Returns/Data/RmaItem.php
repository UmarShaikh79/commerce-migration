<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Data;

/**
 * One line of a return.
 */
class RmaItem
{
    /** @var int */
    public int $id = 0;

    /** @var int */
    public int $rmaId = 0;

    /** @var int */
    public int $orderItemId = 0;

    /** @var float */
    public float $qtyRequested = 0.0;

    /** @var float|null */
    public ?float $qtyAuthorized = null;

    /** @var float|null */
    public ?float $qtyReturned = null;

    /** @var float|null */
    public ?float $qtyApproved = null;

    /** @var bool */
    public bool $decimal = false;

    /** @var string */
    public string $status = '';

    /** @var string */
    public string $name = '';

    /** @var string */
    public string $sku = '';
}
