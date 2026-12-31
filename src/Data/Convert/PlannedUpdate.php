<?php
/**
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Convert;

/**
 * One Commerce update that has not finished.
 */
class PlannedUpdate
{
    public string $name = '';

    public string $description = '';

    /** UTC. */
    public string $startAt = '';

    /** UTC, null when the change stays. */
    public ?string $endAt = null;

    /** True when it has started and only its end is still to come. */
    public bool $running = false;

    /** @var array<int, array<string, mixed>> Rows of the change table, without the update id. */
    public array $changes = [];

    /** @var string[] What differs but cannot be carried as a field. */
    public array $notes = [];
}
