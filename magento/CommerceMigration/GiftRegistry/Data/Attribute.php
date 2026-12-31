<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Data;

/**
 * One field a registry type asks for, as its definition names it.
 */
class Attribute
{
    /** @var string */
    public string $code = '';

    /** @var string */
    public string $label = '';

    /** @var string "registry", "registrant" or "event_information". */
    public string $group = '';

    /** @var string "text", "select", "date" or "country". */
    public string $type = 'text';

    /** @var int */
    public int $sortOrder = 0;

    /** @var bool */
    public bool $required = false;

    /** @var bool */
    public bool $searchable = false;

    /** @var array<string, string> Code to label, for "select". */
    public array $options = [];

    /** @var string */
    public string $default = '';
}
