<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Data;

/**
 * One gift wrapping design.
 */
class Wrapping
{
    /** @var int */
    public int $id = 0;

    /** @var bool */
    public bool $enabled = true;

    /** @var float Price in the base currency. */
    public float $price = 0.0;

    /** @var string File name of the picture, or empty. */
    public string $image = '';

    /** @var string Name in the store view asked for, or the default one. */
    public string $name = '';
}
