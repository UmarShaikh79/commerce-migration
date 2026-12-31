<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Service;

use CommerceMigration\CatalogEvents\Data\Event;
use Magento\Framework\Stdlib\DateTime\DateTime;

/**
 * The status follows from the dates, so it is right even before the cron has stored it.
 */
class EventClock
{
    /** @var DateTime */
    private DateTime $dateTime;

    /**
     * Constructor.
     *
     * @param DateTime $dateTime
     */
    public function __construct(DateTime $dateTime)
    {
        $this->dateTime = $dateTime;
    }

    /**
     * Open from the start to the end, both included.
     *
     * @param string $start UTC.
     * @param string $end UTC.
     * @return int
     */
    public function status(string $start, string $end): int
    {
        if ($start === '') {
            return Event::UPCOMING;
        }

        if ($end === '') {
            return Event::UPCOMING;
        }

        $now = (string) $this->dateTime->gmtDate();
        if ($now < $start) {
            return Event::UPCOMING;
        }

        return $now > $end ? Event::CLOSED : Event::OPEN;
    }
}
