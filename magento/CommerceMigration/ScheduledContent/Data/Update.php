<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Data;

/**
 * A named set of changes that start, and may end, at a set time.
 */
class Update
{
    public const WAITING = 'waiting';

    public const APPLIED = 'applied';

    public const DONE = 'done';

    public const ENDED = 'ended';

    public const FAILED = 'failed';

    /** @var int */
    public int $id = 0;

    /** @var string */
    public string $name = '';

    /** @var string */
    public string $description = '';

    /** @var string UTC, as "Y-m-d H:i:s". */
    public string $startAt = '';

    /** @var string|null UTC, null when the change stays. */
    public ?string $endAt = null;

    /** @var string */
    public string $status = self::WAITING;

    /** @var string */
    public string $message = '';

    /**
     * Whether its changes may still be edited.
     *
     * @return bool
     */
    public function isWaiting(): bool
    {
        return $this->status === self::WAITING;
    }

    /**
     * Whether it can still touch the store.
     *
     * @return bool
     */
    public function isOpen(): bool
    {
        return $this->status === self::WAITING || $this->status === self::APPLIED;
    }
}
