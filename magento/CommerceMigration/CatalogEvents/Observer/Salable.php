<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Observer;

use CommerceMigration\CatalogEvents\Service\EventResolver;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * A product of a sale that is not running cannot be bought, so no buy button shows.
 */
class Salable implements ObserverInterface
{
    /** @var EventResolver */
    private EventResolver $resolver;

    /**
     * Constructor.
     *
     * @param EventResolver $resolver
     */
    public function __construct(EventResolver $resolver)
    {
        $this->resolver = $resolver;
    }

    /**
     * Listens to catalog_product_is_salable_after.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $event = $this->resolver->forCategories((array) $observer->getEvent()->getProduct()->getCategoryIds());
        if ($event === null) {
            return;
        }

        if ($event->isOpen()) {
            return;
        }

        $observer->getEvent()->getSalable()->setIsSalable(false);
    }
}
