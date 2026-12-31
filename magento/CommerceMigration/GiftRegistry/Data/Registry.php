<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Data;

/**
 * A customer's gift registry.
 */
class Registry
{
    /** @var int */
    public int $id = 0;

    /** @var int */
    public int $typeId = 0;

    /** @var int */
    public int $customerId = 0;

    /** @var int */
    public int $websiteId = 0;

    /** @var bool Whether it can be found by search; the link works either way. */
    public bool $public = true;

    /** @var bool */
    public bool $active = true;

    /** @var string The secret part of the shared link. */
    public string $key = '';

    /** @var string */
    public string $title = '';

    /** @var string */
    public string $message = '';

    /** @var array<string, string> Where the gifts go. */
    public array $address = [];

    /** @var array<string, string> Fields of the event, such as its date, kept in their own table. */
    public array $event = [];

    /** @var array<string, string> The type's other fields. */
    public array $custom = [];

    /** @var Registrant[] */
    public array $registrants = [];

    /** @var string */
    public string $createdAt = '';
}
