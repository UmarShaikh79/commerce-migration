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
 * A product whose SKU changes stays in its catalogs.
 */
class RenameItems implements ObserverInterface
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
        $product = $observer->getEvent()->getData('product');
        $former = (string) $product->getOrigData('sku');
        if ($former === '') {
            return;
        }

        if ($former === (string) $product->getSku()) {
            return;
        }
        $this->items->rename($former, (string) $product->getSku());
    }
}
