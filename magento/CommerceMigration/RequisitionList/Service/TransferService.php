<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Service;

use CommerceMigration\RequisitionList\Data\Line;
use CommerceMigration\RequisitionList\Exception\ListException;
use CommerceMigration\RequisitionList\Service\ListService;
use Magento\Sales\Api\OrderRepositoryInterface;

/**
 * Fills a list from another list or from an order of the same customer.
 */
class TransferService
{
    /** @var \CommerceMigration\RequisitionList\Service\ListService */
    private ListService $lists;

    /** @var \Magento\Sales\Api\OrderRepositoryInterface */
    private OrderRepositoryInterface $orders;

    /**
     * Constructor.
     *
     * @param ListService $lists
     * @param OrderRepositoryInterface $orders
     */
    public function __construct(
        ListService $lists,
        OrderRepositoryInterface $orders
    ) {
        $this->lists = $lists;
        $this->orders = $orders;
    }

    /**
     * Copy items to another list, or move them there.
     *
     * @param int $customerId
     * @param int $fromId
     * @param int $toId
     * @param int[] $itemIds
     * @param bool $move
     * @return int How many items.
     * @throws ListException
     */
    public function transfer(int $customerId, int $fromId, int $toId, array $itemIds, bool $move): int
    {
        if ($fromId === $toId) {
            throw new ListException(__('Choose another list.'));
        }

        $lines = array_intersect_key($this->lists->lines($customerId, $fromId), array_flip($itemIds));
        if ($lines === []) {
            throw new ListException(__('Choose at least one item.'));
        }

        $this->lists->get($customerId, $toId);
        foreach ($lines as $itemId => $line) {
            $request = $line->getBuyRequest();
            $this->lists->addItem($customerId, $toId, (int) ($request['product'] ?? 0), $line);
            if ($move) {
                $this->lists->removeItem($customerId, $fromId, $itemId);
            }
        }

        return count($lines);
    }

    /**
     * Add what was ordered to a list.
     *
     * @param int $customerId
     * @param int $orderId
     * @param int $listId
     * @return int How many items.
     * @throws ListException
     */
    public function addOrder(int $customerId, int $orderId, int $listId): int
    {
        $order = $this->orders->get($orderId);
        if ((int) $order->getCustomerId() !== $customerId) {
            throw new ListException(__('The order was not found.'));
        }

        $added = 0;
        foreach ($order->getItems() as $item) {
            if ($item->getParentItemId()) {
                continue;
            }

            $options = (array) $item->getProductOptions();
            $request = (array) ($options['info_buyRequest'] ?? []);
            $sku = (string) $item->getProduct()?->getData('sku') ?: (string) $item->getSku();
            $line = new Line($sku, (float) $item->getQtyOrdered(), $request);
            $this->lists->addItem($customerId, $listId, (int) $item->getProductId(), $line);
            $added++;
        }

        return $added;
    }
}
