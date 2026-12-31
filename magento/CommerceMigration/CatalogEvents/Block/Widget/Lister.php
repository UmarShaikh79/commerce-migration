<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Block\Widget;

use CommerceMigration\CatalogEvents\Data\Event;
use CommerceMigration\CatalogEvents\Model\Config;
use CommerceMigration\CatalogEvents\Model\ResourceModel\Events;
use CommerceMigration\CatalogEvents\Service\EventImage;
use CommerceMigration\CatalogEvents\ViewModel\Banner;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Widget\Block\BlockInterface;

/**
 * The "Catalog Events Carousel" widget. Widgets stored by Commerce name this class's Commerce twin, which
 * di.xml points here.
 */
class Lister extends Template implements BlockInterface
{
    /** @var Config */
    private Config $config;

    /** @var Events */
    private Events $events;

    /** @var EventImage */
    private EventImage $images;

    /** @var Banner */
    private Banner $banner;

    /** @var CategoryRepositoryInterface */
    private CategoryRepositoryInterface $categories;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Config $config
     * @param Events $events
     * @param EventImage $images
     * @param Banner $banner
     * @param CategoryRepositoryInterface $categories
     * @param array $data
     */
    public function __construct(
        Context $context,
        Config $config,
        Events $events,
        EventImage $images,
        Banner $banner,
        CategoryRepositoryInterface $categories,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->config = $config;
        $this->events = $events;
        $this->images = $images;
        $this->banner = $banner;
        $this->categories = $categories;
    }

    /**
     * Always this module's template, whatever path the stored widget names.
     *
     * @return string
     */
    public function getTemplate()
    {
        return 'CommerceMigration_CatalogEvents::lister.phtml';
    }

    /**
     * Running sales first, then coming ones, then ended ones; each with its category.
     *
     * @return array<int, array{event: Event, name: string, url: string, image: string}>
     */
    public function getItems(): array
    {
        if (!$this->config->isEnabled()) {
            return [];
        }

        if (!$this->config->isListerOutput()) {
            return [];
        }

        $storeId = (int) $this->_storeManager->getStore()->getId();
        $events = $this->events->all($storeId);
        usort($events, static function (Event $a, Event $b): int {
            return [$a->status, $a->sortOrder, $a->start] <=> [$b->status, $b->sortOrder, $b->start];
        });
        $items = [];
        foreach ($events as $event) {
            try {
                $category = $this->categories->get($event->categoryId, $storeId);
            } catch (NoSuchEntityException $exception) {
                continue;
            }

            if ($category->getIsActive()) {
                $items[] = [
                    'event' => $event,
                    'name' => (string) $category->getName(),
                    'url' => (string) $category->getUrl(),
                    'image' => $this->images->url($event->image),
                ];
            }
        }

        return $items;
    }

    /**
     * Frame size, from the widget or the settings.
     *
     * @return int
     */
    public function getPageSize(): int
    {
        return (int) $this->getData('limit') ?: $this->config->listerLimit();
    }

    /**
     * Scroll step, from the widget or the settings.
     *
     * @return int
     */
    public function getScrollSize(): int
    {
        return (int) $this->getData('scroll') ?: $this->config->listerScroll();
    }

    /**
     * Dates and countdown formatting.
     *
     * @return Banner
     */
    public function getBanner(): Banner
    {
        return $this->banner;
    }
}
