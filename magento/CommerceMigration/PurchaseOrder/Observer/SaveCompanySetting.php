<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Observer;

use CommerceMigration\PurchaseOrder\Model\ResourceModel\Orders;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Saves the purchase order switch of the company form.
 */
class SaveCompanySetting implements ObserverInterface
{
    /** @var Orders */
    private Orders $orders;

    /**
     * Constructor.
     *
     * @param Orders $orders
     */
    public function __construct(
        Orders $orders
    ) {
        $this->orders = $orders;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $enabled = $observer->getEvent()->getData('request')->getParam('is_purchase_order_enabled');
        if ($enabled === null) {
            return;
        }

        $this->orders->enableCompany((int) $observer->getEvent()->getData('company_id'), (bool) $enabled);
    }
}
