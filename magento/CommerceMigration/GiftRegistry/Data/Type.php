<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Data;

/**
 * A kind of registry, such as a wedding.
 */
class Type
{
    /** @var int */
    public int $id = 0;

    /** @var string */
    public string $code = '';

    /** @var string */
    public string $label = '';

    /** @var bool */
    public bool $listed = true;

    /** @var int */
    public int $sortOrder = 0;

    /** @var Attribute[] In the order they show. */
    public array $attributes = [];
}
