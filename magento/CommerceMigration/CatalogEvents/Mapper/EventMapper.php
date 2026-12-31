<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Mapper;

use CommerceMigration\CatalogEvents\Data\Event;
use CommerceMigration\CatalogEvents\Service\EventClock;

/**
 * Turns a stored row into an event, with the status its dates give now.
 */
class EventMapper
{
    /** @var EventClock */
    private EventClock $clock;

    /**
     * Constructor.
     *
     * @param EventClock $clock
     */
    public function __construct(EventClock $clock)
    {
        $this->clock = $clock;
    }

    /**
     * One event.
     *
     * @param array<string,mixed> $row
     * @return Event
     */
    public function map(array $row): Event
    {
        $event = new Event();
        $event->id = (int) $row['event_id'];
        $event->categoryId = (int) $row['category_id'];
        $event->start = (string) $row['date_start'];
        $event->end = (string) $row['date_end'];
        $event->display = (int) $row['display_state'];
        $event->sortOrder = (int) $row['sort_order'];
        $event->status = $this->clock->status($event->start, $event->end);
        $event->image = (string) ($row['image'] ?? '');

        return $event;
    }
}
