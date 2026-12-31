<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Service;

use CommerceMigration\CatalogEvents\Data\Event;
use CommerceMigration\CatalogEvents\Model\Config;
use CommerceMigration\CatalogEvents\Model\ResourceModel\Events;

/**
 * Which event rules a category or a product. An event covers its category and everything below it.
 */
class EventResolver
{
    /** A path starts with the tree root and the store's root category, which carry no events. */
    private const ROOT_LEVELS = 2;

    /** @var Events */
    private Events $events;

    /** @var Config */
    private Config $config;

    /** @var array<int, Event>|null */
    private ?array $byCategory = null;

    /**
     * Constructor.
     *
     * @param Events $events
     * @param Config $config
     */
    public function __construct(Events $events, Config $config)
    {
        $this->events = $events;
        $this->config = $config;
    }

    /**
     * The event of the category, or of the nearest one above it.
     *
     * @param string $path
     * @return Event|null
     */
    public function forPath(string $path): ?Event
    {
        $byCategory = $this->byCategory();
        foreach (array_reverse(array_slice(explode('/', $path), self::ROOT_LEVELS)) as $categoryId) {
            if (isset($byCategory[(int) $categoryId])) {
                return $byCategory[(int) $categoryId];
            }
        }

        return null;
    }

    /**
     * A product is ruled by events only when every category it is in is. A running sale wins.
     *
     * @param int[] $categoryIds
     * @return Event|null
     */
    public function forCategories(array $categoryIds): ?Event
    {
        if ($categoryIds === []) {
            return null;
        }

        if ($this->byCategory() === []) {
            return null;
        }

        $closed = null;
        $open = null;
        foreach ($this->events->paths($categoryIds) as $path) {
            $event = $this->forPath($path);
            if ($event === null) {
                return null;
            }

            if ($event->isOpen()) {
                $open = $event;
                continue;
            }

            $closed = $event;
        }

        return $open ?? $closed;
    }

    /**
     * Events by category, none when the feature is off.
     *
     * @return array<int, Event>
     */
    private function byCategory(): array
    {
        if ($this->byCategory !== null) {
            return $this->byCategory;
        }

        $this->byCategory = [];
        foreach ($this->config->isEnabled() ? $this->events->all() : [] as $event) {
            $this->byCategory[$event->categoryId] = $event;
        }

        return $this->byCategory;
    }
}
