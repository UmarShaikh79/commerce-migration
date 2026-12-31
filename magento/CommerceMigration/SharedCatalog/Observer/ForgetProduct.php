<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Observer;

use CommerceMigration\SharedCatalog\Model\ResourceModel\ProductItems;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * A deleted product leaves its catalogs.
 */
class ForgetProduct implements ObserverInterface
{
    /** @var ProductItems */
    private ProductItems $items;

    /**
     * Constructor.
     *
     * @param ProductItems $items
     */
    public function __construct(
        ProductItems $items
    ) {
        $this->items = $items;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $this->items->forget((string) $observer->getEvent()->getData('product')->getSku());
    }
}
