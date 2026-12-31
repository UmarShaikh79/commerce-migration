<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Service;

use CommerceMigration\ScheduledContent\Data\Change;
use CommerceMigration\ScheduledContent\Data\Update;
use CommerceMigration\ScheduledContent\Exception\ChangeException;
use CommerceMigration\ScheduledContent\Model\ResourceModel\Updates;

/**
 * Two updates must not hold the same field at the same time, or the value put back at the end would be wrong.
 */
class OverlapCheck
{
    /** @var Updates */
    private Updates $updates;

    /**
     * Constructor.
     *
     * @param Updates $updates
     */
    public function __construct(Updates $updates)
    {
        $this->updates = $updates;
    }

    /**
     * Refuses a change that another open update already holds in that period.
     *
     * @param Update $update
     * @param Change $change
     * @return void
     * @throws ChangeException
     */
    public function assertFree(Update $update, Change $change): void
    {
        foreach ($this->updates->othersChanging($change) as $other) {
            if (!$this->overlaps($update, $other)) {
                continue;
            }

            throw new ChangeException(
                __('The update "%1" already changes %2 in that period.', $other->name, $change->field)
            );
        }
    }

    /**
     * Whether one starts while the other still holds its value. A change without an end holds only its start.
     *
     * @param Update $a
     * @param Update $b
     * @return bool
     */
    public function overlaps(Update $a, Update $b): bool
    {
        if ($a->startAt === $b->startAt) {
            return true;
        }

        [$first, $second] = $a->startAt < $b->startAt ? [$a, $b] : [$b, $a];

        return $first->endAt !== null && $second->startAt < $first->endAt;
    }
}
