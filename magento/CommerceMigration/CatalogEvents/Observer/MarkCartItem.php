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
 * Notes on a cart line which sale it came from; orders keep it.
 */
class MarkCartItem implements ObserverInterface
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
     * Listens to sales_quote_product_add_after.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        foreach ($observer->getEvent()->getItems() as $item) {
            $event = $this->resolver->forCategories((array) $item->getProduct()->getCategoryIds());
            if ($event !== null) {
                $item->setEventId($event->id);
            }
        }
    }
}
