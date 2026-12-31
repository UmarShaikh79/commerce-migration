<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Service;

use CommerceMigration\CatalogEvents\Data\Event;
use CommerceMigration\CatalogEvents\Exception\EventException;
use CommerceMigration\CatalogEvents\Model\ResourceModel\Events;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

/**
 * What the admin may do with a sale event. Times are typed in the store's time zone.
 */
class EventSaver
{
    /** @var Events */
    private Events $events;

    /** @var EventClock */
    private EventClock $clock;

    /** @var TimezoneInterface */
    private TimezoneInterface $timezone;

    /** @var CacheCleaner */
    private CacheCleaner $cache;

    /**
     * Constructor.
     *
     * @param Events $events
     * @param EventClock $clock
     * @param TimezoneInterface $timezone
     * @param CacheCleaner $cache
     */
    public function __construct(Events $events, EventClock $clock, TimezoneInterface $timezone, CacheCleaner $cache)
    {
        $this->events = $events;
        $this->clock = $clock;
        $this->timezone = $timezone;
        $this->cache = $cache;
    }

    /**
     * Adds or changes an event.
     *
     * @param int $eventId Zero for a new one.
     * @param int $categoryId
     * @param string $start As typed.
     * @param string $end As typed.
     * @param int $display
     * @param int $sortOrder
     * @return int
     * @throws EventException
     */
    public function save(int $eventId, int $categoryId, string $start, string $end, int $display, int $sortOrder): int
    {
        if ($categoryId < 1) {
            throw new EventException(__('Choose a category.'));
        }

        if ($this->events->paths([$categoryId]) === []) {
            throw new EventException(__('Choose a category.'));
        }

        $taken = $this->events->ofCategory($categoryId);
        if ($taken !== null) {
            if ($taken->id !== $eventId) {
                throw new EventException(__('This category already has an event.'));
            }
        }

        $event = new Event();
        $event->id = $eventId;
        $event->categoryId = $categoryId;
        $event->start = $this->toUtc($start, (string) __('Start Date'));
        $event->end = $this->toUtc($end, (string) __('End Date'));
        if ($event->end <= $event->start) {
            throw new EventException(__('Please make sure the end date follows the start date.'));
        }

        $event->display = $display & (Event::ON_CATEGORY_PAGE | Event::ON_PRODUCT_PAGE);
        $event->sortOrder = $sortOrder;
        $event->status = $this->clock->status($event->start, $event->end);
        $saved = $this->events->save($event);
        $this->cache->clean();

        return $saved;
    }

    /**
     * Removes an event.
     *
     * @param int $eventId
     * @return void
     */
    public function delete(int $eventId): void
    {
        $this->events->delete($eventId);
        $this->cache->clean();
    }

    /**
     * A typed time as UTC.
     *
     * @param string $local
     * @param string $label
     * @return string
     * @throws EventException
     */
    private function toUtc(string $local, string $label): string
    {
        if (trim($local) === '') {
            throw new EventException(__('%1 is required.', $label));
        }

        try {
            $moment = new \DateTimeImmutable($local, new \DateTimeZone($this->timezone->getConfigTimezone()));
        } catch (\Exception $exception) {
            throw new EventException(__('"%1" is not a date and time.', $local));
        }

        return $moment->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
