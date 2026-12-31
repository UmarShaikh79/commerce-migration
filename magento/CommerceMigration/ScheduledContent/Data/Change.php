<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Data;

/**
 * One new value of one field of one thing, in one store view.
 */
class Change
{
    /** @var int */
    public int $id = 0;

    /** @var int */
    public int $updateId = 0;

    /** @var string */
    public string $type = '';

    /** @var int */
    public int $entityId = 0;

    /** @var int */
    public int $storeId = 0;

    /** @var string */
    public string $field = '';

    /** @var string|null Null empties the field, or goes back to the default of all store views. */
    public ?string $value = null;

    /** @var string|null */
    public ?string $oldValue = null;
}
