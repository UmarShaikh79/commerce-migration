<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Data;

/**
 * A field of a return line, as the store defined it.
 */
class Attribute
{
    /** @var int */
    public int $id = 0;

    /** @var string */
    public string $code = '';

    /** @var string */
    public string $label = '';

    /** @var string */
    public string $input = '';

    /** @var string */
    public string $backend = '';

    /** @var bool */
    public bool $required = false;

    /** @var bool */
    public bool $visible = true;

    /** @var int */
    public int $sortOrder = 0;

    /** @var array */
    public array $options = [];
}
