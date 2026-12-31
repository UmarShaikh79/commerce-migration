<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Data;

/**
 * A person the gifts are for.
 */
class Registrant
{
    /** @var string */
    public string $firstname = '';

    /** @var string */
    public string $lastname = '';

    /** @var string */
    public string $email = '';

    /** @var array<string, string> The type's fields about a person, such as the role. */
    public array $custom = [];
}
