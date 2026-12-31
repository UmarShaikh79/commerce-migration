<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Test\Unit\Service;

use CommerceMigration\CatalogEvents\Data\Event;
use CommerceMigration\CatalogEvents\Exception\EventException;
use CommerceMigration\CatalogEvents\Model\ResourceModel\Events;
use CommerceMigration\CatalogEvents\Service\CacheCleaner;
use CommerceMigration\CatalogEvents\Service\EventClock;
use CommerceMigration\CatalogEvents\Service\EventSaver;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use PHPUnit\Framework\TestCase;

class EventSaverTest extends TestCase
{
    /** @var Event|null */
    private ?Event $saved = null;

    /**
     * Typed times are stored as UTC with the status they give.
     *
     * @return void
     */
    public function testStoresUtc(): void
    {
        $this->saver(null)->save(0, 3, '2027-01-01T10:00', '2027-01-02T10:00', 7, 2);

        self::assertSame('2027-01-01 15:00:00', $this->saved->start);
        self::assertSame(3, $this->saved->display);
        self::assertSame(Event::UPCOMING, $this->saved->status);
    }

    /**
     * A category holds one event.
     *
     * @return void
     */
    public function testOnePerCategory(): void
    {
        $taken = new Event();
        $taken->id = 8;

        $this->expectException(EventException::class);
        $this->saver($taken)->save(0, 3, '2027-01-01T10:00', '2027-01-02T10:00', 3, 0);
    }

    /**
     * The end follows the start.
     *
     * @return void
     */
    public function testEndAfterStart(): void
    {
        $this->expectException(EventException::class);
        $this->saver(null)->save(0, 3, '2027-01-02T10:00', '2027-01-01T10:00', 3, 0);
    }

    /**
     * A saver in New York time.
     *
     * @param Event|null $taken
     * @return EventSaver
     */
    private function saver(?Event $taken): EventSaver
    {
        $events = $this->createMock(Events::class);
        $events->method('paths')->willReturn([3 => '1/2/3']);
        $events->method('ofCategory')->willReturn($taken);
        $events->method('save')->willReturnCallback(function (Event $event): int {
            $this->saved = $event;

            return 1;
        });
        $dateTime = $this->createMock(DateTime::class);
        $dateTime->method('gmtDate')->willReturn('2026-12-01 00:00:00');
        $timezone = $this->createMock(TimezoneInterface::class);
        $timezone->method('getConfigTimezone')->willReturn('America/New_York');

        return new EventSaver($events, new EventClock($dateTime), $timezone, $this->createMock(CacheCleaner::class));
    }
}
