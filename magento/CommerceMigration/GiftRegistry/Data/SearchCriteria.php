<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Data;

/**
 * What a visitor searches registries by.
 */
class SearchCriteria
{
    /** @var string */
    public string $firstname = '';

    /** @var string */
    public string $lastname = '';

    /** @var string */
    public string $email = '';

    /** @var string */
    public string $key = '';

    /** @var int */
    public int $typeId = 0;
}
