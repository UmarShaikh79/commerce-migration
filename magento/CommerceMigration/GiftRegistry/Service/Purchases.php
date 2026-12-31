<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Service;

use CommerceMigration\GiftRegistry\Model\ResourceModel\Items;
use CommerceMigration\GiftRegistry\Model\ResourceModel\Registries;
use Magento\Sales\Model\Order;

/**
 * Counts what an order bought from registries and tells their owners.
 */
class Purchases
{
    /** @var Items */
    private Items $items;

    /** @var Registries */
    private Registries $registries;

    /** @var Mailer */
    private Mailer $mailer;

    /**
     * Constructor.
     *
     * @param Items $items
     * @param Registries $registries
     * @param Mailer $mailer
     */
    public function __construct(Items $items, Registries $registries, Mailer $mailer)
    {
        $this->items = $items;
        $this->registries = $registries;
        $this->mailer = $mailer;
    }

    /**
     * Records the lines of a placed order.
     *
     * @param Order $order
     * @return void
     */
    public function record(Order $order): void
    {
        $bought = [];
        foreach ($order->getAllVisibleItems() as $line) {
            $item = $this->items->find((int) $line->getData('giftregistry_item_id'));
            if ($item === null) {
                continue;
            }

            $qty = (float) $line->getQtyOrdered();
            $this->items->addFulfilled($item->id, $qty);
            $bought[$item->registryId][] = (string) __('%1: %2', $line->getName(), $qty);
        }

        foreach ($bought as $registryId => $lines) {
            $registry = $this->registries->find($registryId);
            if ($registry !== null) {
                $this->mailer->bought($registry, implode(', ', $lines));
            }
        }
    }
}
