<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Service;

use CommerceMigration\RewardPoints\Data\Change;
use CommerceMigration\RewardPoints\Model\Config;
use CommerceMigration\RewardPoints\Model\ResourceModel\Points;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Creditmemo;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Takes back points an order earned when it is refunded.
 */
class VoidService
{
    /** @var Config */
    private Config $config;

    /** @var Points */
    private Points $resource;

    /** @var PointsService */
    private PointsService $points;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param Points $resource
     * @param PointsService $points
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        Config $config,
        Points $resource,
        PointsService $points,
        StoreManagerInterface $storeManager
    ) {
        $this->config = $config;
        $this->resource = $resource;
        $this->points = $points;
        $this->storeManager = $storeManager;
    }

    /**
     * What the order would earn on the money still with the store is kept; the rest is taken back.
     *
     * Money put on store credit is still with the store.
     *
     * @param Order $order
     * @return void
     */
    public function purchase(Order $order): void
    {
        $entry = $this->entry($order, PointsService::ORDER);
        $details = json_decode((string) ($entry['additional_data'] ?? ''), true);
        $rate = $details['rate'] ?? [];
        if ((float) ($rate['currency_amount'] ?? 0) <= 0) {
            return;
        }

        $refunded = (float) $order->getBaseTotalRefunded()
            - (float) $order->getBaseTaxRefunded()
            - (float) $order->getBaseShippingRefunded();
        $kept = (float) $order->getBaseGrandTotal()
            - (float) $order->getBaseTaxAmount()
            - (float) $order->getBaseShippingAmount()
            - $refunded
            + max(0.0, min((float) $order->getData('bs_customer_bal_total_refunded'), $refunded));
        $deserved = (int) floor(round($kept / (float) $rate['currency_amount'], 6)) * (int) $rate['points'];
        $this->take($order, $entry, (int) $entry['points_delta'] - (int) $entry['points_voided'] - $deserved);
    }

    /**
     * Points from cart price rules are taken back once every item is refunded.
     *
     * @param Order $order
     * @return void
     */
    public function promotion(Order $order): void
    {
        if ($this->refundedQty($order) < (float) $order->getTotalQtyOrdered()) {
            return;
        }

        $entry = $this->entry($order, PointsService::PROMOTION);
        if ($entry === []) {
            return;
        }

        $this->take($order, $entry, (int) $entry['points_delta'] - (int) $entry['points_voided']);
    }

    /**
     * Entry the void service.
     *
     * @param Order $order
     * @param int $action
     * @return array<string, mixed>
     */
    private function entry(Order $order, int $action): array
    {
        if (!$order->getCustomerId()) {
            return [];
        }

        $customerId = (int) $order->getCustomerId();

        return $this->resource->entryFor($customerId, $this->websiteId($order), $action, (int) $order->getEntityId());
    }

    /**
     * No more than the customer has is taken. What was due is marked, so it is not asked for twice.
     *
     * @param Order $order
     * @param array<string,mixed> $entry
     * @param int $due
     * @return void
     */
    private function take(Order $order, array $entry, int $due): void
    {
        $websiteId = $this->websiteId($order);
        $customerId = (int) $order->getCustomerId();
        $balance = $this->points->balance($customerId, $websiteId);
        if ($due <= 0) {
            return;
        }

        if ($balance <= 0) {
            return;
        }

        $due = min($due, $balance);
        if ($this->config->number('general/deduct_automatically', $websiteId) === 1) {
            $this->points->change($customerId, $websiteId, new Change(
                -$due,
                PointsService::VOIDED,
                (string) __('Order #%1 refunded', $order->getIncrementId()),
                (int) $order->getEntityId(),
                0.0,
                (string) $order->getIncrementId()
            ));
            $order->addCommentToStatusHistory((string) __('%1 points were deducted because of refund.', $due));
        }

        $this->resource->writeVoided((int) $entry['history_id'], (int) $entry['points_voided'] + $due);
    }

    /**
     * Quantity on all credit memos, counting a product with options once.
     *
     * @param Order $order
     * @return float
     */
    private function refundedQty(Order $order): float
    {
        $total = 0.0;
        foreach ($order->getAllItems() as $item) {
            if (!$item->getParentItem()) {
                $total += (float) $item->getQtyRefunded();
            }
        }

        return $total;
    }

    /**
     * Website id.
     *
     * @param Order $order
     * @return int
     */
    private function websiteId(Order $order): int
    {
        return (int) $this->storeManager->getStore($order->getStoreId())->getWebsiteId();
    }
}
