<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Observer;

use CommerceMigration\GiftRegistry\Model\ResourceModel\Items;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * A deleted product leaves every registry.
 */
class ForgetProduct implements ObserverInterface
{
    /** @var Items */
    private Items $items;

    /**
     * Constructor.
     *
     * @param Items $items
     */
    public function __construct(Items $items)
    {
        $this->items = $items;
    }

    /**
     * Listens to catalog_product_delete_after.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $this->items->deleteProduct((int) $observer->getEvent()->getProduct()->getId());
    }
}
