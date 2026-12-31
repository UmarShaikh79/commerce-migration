<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Observer;

use CommerceMigration\PurchaseOrder\Model\ResourceModel\Orders;
use CommerceMigration\PurchaseOrder\Model\Status;
use CommerceMigration\PurchaseOrder\Service\PlacementService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Notes the sales order on its purchase order.
 */
class CloseOrder implements ObserverInterface
{
    /** @var Orders */
    private Orders $orders;

    /** @var PlacementService */
    private PlacementService $placement;

    /**
     * Constructor.
     *
     * @param Orders $orders
     * @param PlacementService $placement
     */
    public function __construct(
        Orders $orders,
        PlacementService $placement
    ) {
        $this->orders = $orders;
        $this->placement = $placement;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $quote = $observer->getEvent()->getData('quote');
        $order = $observer->getEvent()->getData('order');
        $purchaseOrder = $this->orders->ofQuote((int) $quote->getId());
        if ($purchaseOrder === []) {
            return;
        }

        if (!in_array((string) $purchaseOrder['status'], Status::PLACEABLE, true)) {
            return;
        }

        $this->placement->placed(
            (int) $purchaseOrder['entity_id'],
            (int) $order->getId(),
            (string) $order->getIncrementId(),
            (int) $quote->getCustomerId()
        );
    }
}
