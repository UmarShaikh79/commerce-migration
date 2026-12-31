<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Service;

use CommerceMigration\PurchaseOrder\Exception\PurchaseOrderException;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Orders;
use CommerceMigration\PurchaseOrder\Model\Status;
use CommerceMigration\PurchaseOrder\Service\Mailer;
use CommerceMigration\PurchaseOrder\Service\PlacingState;
use Magento\Framework\Exception\LocalizedException;
use Magento\Payment\Helper\Data as PaymentData;
use Magento\Quote\Api\CartManagementInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Turns an approved purchase order into a sales order.
 */
class PlacementService
{
    /** @var Orders */
    private Orders $orders;

    /** @var CartRepositoryInterface */
    private CartRepositoryInterface $carts;

    /** @var CartManagementInterface */
    private CartManagementInterface $checkout;

    /** @var PaymentData */
    private PaymentData $payments;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var PlacingState */
    private PlacingState $state;

    /** @var Mailer */
    private Mailer $mailer;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Orders $orders
     * @param CartRepositoryInterface $carts
     * @param CartManagementInterface $checkout
     * @param PaymentData $payments
     * @param StoreManagerInterface $storeManager
     * @param PlacingState $state
     * @param Mailer $mailer
     * @param LoggerInterface $logger
     */
    public function __construct(
        Orders $orders,
        CartRepositoryInterface $carts,
        CartManagementInterface $checkout,
        PaymentData $payments,
        StoreManagerInterface $storeManager,
        PlacingState $state,
        Mailer $mailer,
        LoggerInterface $logger
    ) {
        $this->orders = $orders;
        $this->carts = $carts;
        $this->checkout = $checkout;
        $this->payments = $payments;
        $this->storeManager = $storeManager;
        $this->state = $state;
        $this->mailer = $mailer;
        $this->logger = $logger;
    }

    /**
     * What follows the last approval: offline payments are ordered at once, others wait for the buyer to pay.
     *
     * @param int $entityId
     * @param int $actorId Zero for an automatic approval.
     * @return void
     */
    public function approved(int $entityId, int $actorId): void
    {
        $order = $this->orders->find($entityId);
        $offline = $this->isOffline((string) $order['payment_method']);
        $this->orders->update($entityId, ['status' => $offline ? Status::APPROVED : Status::PAYMENT_DUE]);
        $event = 'purchase_order_approved' . ($offline ? '' : '_payment_details');
        $this->mailer->toBuyer($entityId, $event);
        if (!$offline) {
            return;
        }

        try {
            $this->place($entityId, $actorId);
        } catch (LocalizedException $exception) {
            // the order keeps the status "order failed" and the reason; the buyer can try again
            $this->logger->info('Approved purchase order not placed: ' . $exception->getMessage());
        }
    }

    /**
     * Place the sales order for an approved purchase order.
     *
     * @param int $entityId
     * @param int $actorId
     * @return int Order id.
     * @throws PurchaseOrderException
     */
    public function place(int $entityId, int $actorId): int
    {
        $order = $this->orders->find($entityId);
        if (!$this->isPlaceable($order)) {
            throw new PurchaseOrderException(__('This purchase order cannot be placed.'));
        }

        $quoteId = (int) $order['quote_id'];
        $store = $this->storeManager->getStore()->getId();
        try {
            $cart = $this->carts->get($quoteId);
            $this->storeManager->setCurrentStore($cart->getStoreId());
            $this->orders->update($entityId, ['status' => Status::IN_PROGRESS]);
            $this->state->set($quoteId);
            $cart->setIsActive(true);
            $this->carts->save($cart);
            $orderId = (int) $this->checkout->placeOrder($quoteId);
        } catch (\Exception $exception) {
            $this->failed($entityId, $quoteId, $exception);
            throw new PurchaseOrderException(__('The order could not be placed: %1', $exception->getMessage()));
        } finally {
            $this->state->set(0);
            $this->storeManager->setCurrentStore($store);
        }

        return $orderId;
    }

    /**
     * Let the buyer finish the order in the checkout, with the cart as it was approved.
     *
     * @param int $entityId
     * @param int $customerId
     * @return int Cart id.
     * @throws PurchaseOrderException
     */
    public function openCheckout(int $entityId, int $customerId): int
    {
        $order = $this->orders->find($entityId);
        if (!$this->isPlaceable($order)) {
            throw new PurchaseOrderException(__('This purchase order cannot be placed.'));
        }

        if ((int) $order['creator_id'] !== $customerId) {
            throw new PurchaseOrderException(__('This purchase order cannot be placed.'));
        }

        $quoteId = (int) $order['quote_id'];
        $this->orders->deactivateOtherCarts($customerId, $quoteId);
        $cart = $this->carts->get($quoteId);
        $cart->setIsActive(true);
        $this->carts->save($cart);

        return $quoteId;
    }

    /**
     * Note that the sales order exists.
     *
     * @param int $entityId
     * @param int $orderId
     * @param string $number
     * @param int $actorId
     * @return void
     */
    public function placed(int $entityId, int $orderId, string $number, int $actorId): void
    {
        $values = ['status' => Status::PLACED, 'order_id' => $orderId, 'order_increment_id' => $number];
        $this->orders->update($entityId, $values);
        $this->orders->log($entityId, 'place_order', $actorId, ['order_increment_id' => $number]);
    }

    /**
     * Tells whether it is offline.
     *
     * @param string $method
     * @return bool
     */
    public function isOffline(string $method): bool
    {
        try {
            return (bool) $this->payments->getMethodInstance($method)->isOffline();
        } catch (LocalizedException $exception) {
            return false;
        }
    }

    /**
     * Tells whether it is placeable.
     *
     * @param array<string,mixed> $order
     * @return bool
     */
    private function isPlaceable(array $order): bool
    {
        return $order !== [] && in_array((string) $order['status'], Status::PLACEABLE, true) && !$order['order_id'];
    }

    /**
     * Failed the placement service.
     *
     * @param int $entityId
     * @param int $quoteId
     * @param \Exception $exception
     * @return void
     */
    private function failed(int $entityId, int $quoteId, \Exception $exception): void
    {
        $this->logger->error('Purchase order not placed.', ['exception' => $exception]);
        $this->orders->update($entityId, ['status' => Status::FAILED]);
        $this->orders->log($entityId, 'place_order_fail', 0, ['error_message' => $exception->getMessage()]);
        $this->mailer->toBuyer($entityId, 'purchase_order_order_place_failed');
        try {
            $cart = $this->carts->get($quoteId);
            $cart->setIsActive(false);
            $this->carts->save($cart);
        } catch (\Exception $second) {
            $this->logger->error('Cart not put away.', ['exception' => $second]);
        }
    }
}
