<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Test\Unit\Service;

use CommerceMigration\CatalogEvents\Data\Event;
use CommerceMigration\CatalogEvents\Model\Config;
use CommerceMigration\CatalogEvents\Model\ResourceModel\Events;
use CommerceMigration\CatalogEvents\Service\EventResolver;
use PHPUnit\Framework\TestCase;

class EventResolverTest extends TestCase
{
    /**
     * An event covers what is below it; the nearest one wins.
     *
     * @return void
     */
    public function testPath(): void
    {
        $resolver = $this->resolver([$this->event(3, Event::OPEN), $this->event(4, Event::CLOSED)], []);

        self::assertSame(3, $resolver->forPath('1/2/3')->categoryId);
        self::assertSame(3, $resolver->forPath('1/2/3/9')->categoryId);
        self::assertSame(4, $resolver->forPath('1/2/3/4')->categoryId);
        self::assertNull($resolver->forPath('1/2/5'));
    }

    /**
     * One category without a sale frees the product; a running sale wins over a closed one.
     *
     * @return void
     */
    public function testProduct(): void
    {
        $events = [$this->event(3, Event::OPEN), $this->event(4, Event::CLOSED)];

        self::assertNull($this->resolver($events, [4 => '1/2/4', 5 => '1/2/5'])->forCategories([4, 5]));
        self::assertTrue($this->resolver($events, [3 => '1/2/3', 4 => '1/2/4'])->forCategories([3, 4])->isOpen());
        self::assertFalse($this->resolver($events, [4 => '1/2/4'])->forCategories([4])->isOpen());
        self::assertNull($this->resolver($events, [])->forCategories([]));
    }

    /**
     * Nothing applies when the feature is off.
     *
     * @return void
     */
    public function testDisabled(): void
    {
        self::assertNull($this->resolver([$this->event(3, Event::CLOSED)], [], false)->forPath('1/2/3'));
    }

    /**
     * An event of a category.
     *
     * @param int $categoryId
     * @param int $status
     * @return Event
     */
    private function event(int $categoryId, int $status): Event
    {
        $event = new Event();
        $event->categoryId = $categoryId;
        $event->status = $status;

        return $event;
    }

    /**
     * A resolver over stored events and category paths.
     *
     * @param Event[] $events
     * @param array<int,string> $paths
     * @param bool $enabled
     * @return EventResolver
     */
    private function resolver(array $events, array $paths, bool $enabled = true): EventResolver
    {
        $store = $this->createMock(Events::class);
        $store->method('all')->willReturn($events);
        $store->method('paths')->willReturn($paths);
        $config = $this->createMock(Config::class);
        $config->method('isEnabled')->willReturn($enabled);

        return new EventResolver($store, $config);
    }
}
