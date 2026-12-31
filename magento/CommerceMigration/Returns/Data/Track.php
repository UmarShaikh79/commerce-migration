<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Data;

/**
 * A parcel on its way back.
 */
class Track
{
    /** @var int */
    public int $id = 0;

    /** @var int */
    public int $rmaId = 0;

    /** @var string */
    public string $number = '';

    /** @var string */
    public string $carrierCode = '';

    /** @var string */
    public string $carrierTitle = '';

    /** @var bool */
    public bool $byAdmin = false;
}
