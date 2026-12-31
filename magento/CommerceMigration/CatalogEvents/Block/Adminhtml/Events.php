<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Block\Adminhtml;

use CommerceMigration\CatalogEvents\Data\Event;
use CommerceMigration\CatalogEvents\Model\ResourceModel\Events as EventStore;
use CommerceMigration\CatalogEvents\Service\EventImage;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory;
use Magento\Store\Model\System\Store as SystemStore;

/**
 * What the event list and form show.
 */
class Events extends Template
{
    /** @var EventStore */
    private EventStore $events;

    /** @var EventImage */
    private EventImage $images;

    /** @var CollectionFactory */
    private CollectionFactory $categories;

    /** @var SystemStore */
    private SystemStore $stores;

    /** @var array<int, string>|null */
    private ?array $names = null;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param EventStore $events
     * @param EventImage $images
     * @param CollectionFactory $categories
     * @param SystemStore $stores
     * @param array $data
     */
    public function __construct(
        Context $context,
        EventStore $events,
        EventImage $images,
        CollectionFactory $categories,
        SystemStore $stores,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->events = $events;
        $this->images = $images;
        $this->categories = $categories;
        $this->stores = $stores;
    }

    /**
     * The stored events.
     *
     * @return Event[]
     */
    public function getEvents(): array
    {
        return $this->events->all();
    }

    /**
     * The event of the form; a new one may come with a category.
     *
     * @return Event
     */
    public function getCurrent(): Event
    {
        $found = $this->events->find((int) $this->getRequest()->getParam('event_id'), $this->getImageStore());
        if ($found !== null) {
            return $found;
        }

        $event = new Event();
        $event->categoryId = (int) $this->getRequest()->getParam('category_id');

        return $event;
    }

    /**
     * Categories below the store roots, indented by level.
     *
     * @return array<int, string>
     */
    public function getCategories(): array
    {
        if ($this->names !== null) {
            return $this->names;
        }

        $collection = $this->categories->create()->addAttributeToSelect('name')->setOrder('path', 'ASC');
        $byId = [];
        foreach ($collection as $category) {
            $byId[(int) $category->getId()] = $category;
        }

        uasort($byId, static function ($a, $b): int {
            $left = array_map('intval', explode('/', (string) $a->getPath()));
            $right = array_map('intval', explode('/', (string) $b->getPath()));

            return $left <=> $right ?: count($left) <=> count($right);
        });
        $this->names = [];
        foreach ($byId as $categoryId => $category) {
            if ((int) $category->getLevel() > 1) {
                $indent = str_repeat('- ', (int) $category->getLevel() - 2);
                $this->names[$categoryId] = $indent . $category->getName() . ' (ID ' . $categoryId . ')';
            }
        }

        return $this->names;
    }

    /**
     * Name of an event's category.
     *
     * @param Event $event
     * @return string
     */
    public function getCategoryName(Event $event): string
    {
        return ltrim($this->getCategories()[$event->categoryId] ?? (string) $event->categoryId, '- ');
    }

    /**
     * A stored time as a datetime input wants it.
     *
     * @param string $utc
     * @return string
     */
    public function inputTime(string $utc): string
    {
        if ($utc === '') {
            return '';
        }

        $zone = new \DateTimeZone($this->_localeDate->getConfigTimezone());

        return (new \DateTime($utc, new \DateTimeZone('UTC')))->setTimezone($zone)->format('Y-m-d\TH:i');
    }

    /**
     * The admin's time zone.
     *
     * @return string
     */
    public function getZone(): string
    {
        return $this->_localeDate->getConfigTimezone();
    }

    /**
     * Store view whose image the form shows.
     *
     * @return int
     */
    public function getImageStore(): int
    {
        return (int) $this->getRequest()->getParam('store');
    }

    /**
     * Store views to choose from.
     *
     * @return array<int, string>
     */
    public function getStoreViews(): array
    {
        $views = [0 => (string) __('All Store Views')];
        foreach ($this->stores->getStoreCollection() as $store) {
            $views[(int) $store->getId()] = (string) $store->getName();
        }

        return $views;
    }

    /**
     * Address of an event's picture.
     *
     * @param Event $event
     * @return string
     */
    public function getImageUrl(Event $event): string
    {
        return $this->images->url($event->image);
    }

    /**
     * Status in words.
     *
     * @param Event $event
     * @return string
     */
    public function getStatusText(Event $event): string
    {
        $texts = [Event::OPEN => __('Open'), Event::UPCOMING => __('Upcoming'), Event::CLOSED => __('Closed')];

        return (string) $texts[$event->status];
    }
}
