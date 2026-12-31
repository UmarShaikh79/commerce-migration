<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Observer;

use CommerceMigration\GiftRegistry\Service\Purchases;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Counts what a placed order bought from registries.
 */
class RecordPurchases implements ObserverInterface
{
    /** @var Purchases */
    private Purchases $purchases;

    /**
     * Constructor.
     *
     * @param Purchases $purchases
     */
    public function __construct(Purchases $purchases)
    {
        $this->purchases = $purchases;
    }

    /**
     * Listens to sales_order_place_after.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $this->purchases->record($observer->getEvent()->getOrder());
    }
}
