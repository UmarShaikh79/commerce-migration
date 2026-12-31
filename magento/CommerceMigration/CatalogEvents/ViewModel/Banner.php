<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\ViewModel;

use CommerceMigration\CatalogEvents\Data\Event;
use CommerceMigration\CatalogEvents\Service\EventResolver;
use Magento\Catalog\Helper\Data as CatalogHelper;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The sale banner of the category and product pages.
 */
class Banner implements ArgumentInterface
{
    /** @var CatalogHelper */
    private CatalogHelper $catalog;

    /** @var EventResolver */
    private EventResolver $resolver;

    /** @var TimezoneInterface */
    private TimezoneInterface $timezone;

    /**
     * Constructor.
     *
     * @param CatalogHelper $catalog
     * @param EventResolver $resolver
     * @param TimezoneInterface $timezone
     */
    public function __construct(CatalogHelper $catalog, EventResolver $resolver, TimezoneInterface $timezone)
    {
        $this->catalog = $catalog;
        $this->resolver = $resolver;
        $this->timezone = $timezone;
    }

    /**
     * The event of the category page, when it shows there.
     *
     * @return Event|null
     */
    public function onCategory(): ?Event
    {
        $category = $this->catalog->getCategory();
        $event = $category === null ? null : $this->resolver->forPath((string) $category->getPath());

        return $event !== null && $event->showsOn(Event::ON_CATEGORY_PAGE) ? $event : null;
    }

    /**
     * The event of the product page: that of the category walked through, else of the product.
     *
     * @return Event|null
     */
    public function onProduct(): ?Event
    {
        $product = $this->catalog->getProduct();
        if ($product === null) {
            return null;
        }

        $category = $this->catalog->getCategory();
        $categoryIds = (array) $product->getCategoryIds();
        // With sales from several categories there is no single countdown to show.
        if ($category === null) {
            if (count($categoryIds) > 1) {
                return null;
            }
        }

        $event = $category === null
            ? $this->resolver->forCategories($categoryIds)
            : $this->resolver->forPath((string) $category->getPath());

        return $event !== null && $event->showsOn(Event::ON_PRODUCT_PAGE) ? $event : null;
    }

    /**
     * A stored time as the shopper reads it.
     *
     * @param string $utc
     * @return string
     */
    public function date(string $utc): string
    {
        $moment = new \DateTime($utc, new \DateTimeZone('UTC'));

        return $this->timezone->formatDateTime($moment, \IntlDateFormatter::MEDIUM, \IntlDateFormatter::LONG);
    }

    /**
     * A stored time as seconds, for the countdown.
     *
     * @param string $utc
     * @return int
     */
    public function timestamp(string $utc): int
    {
        return (int) strtotime($utc . ' UTC');
    }
}
