<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Service;

use CommerceMigration\Returns\Data\Rma;
use CommerceMigration\Returns\Data\RmaItem;
use CommerceMigration\Returns\Exception\ReturnException;
use CommerceMigration\Returns\Model\ResourceModel\Returns;
use CommerceMigration\Returns\Model\Status;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderItemInterface;

/**
 * Opens a return for an order the caller has already proved to be theirs.
 */
class RequestService
{
    /** @var ReturnableItems */
    private ReturnableItems $returnable;

    /** @var ItemValues */
    private ItemValues $values;

    /** @var Returns */
    private Returns $returns;

    /** @var Mailer */
    private Mailer $mailer;

    /** @var DateTime */
    private DateTime $dateTime;

    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /**
     * Constructor.
     *
     * @param ReturnableItems $returnable
     * @param ItemValues $values
     * @param Returns $returns
     * @param Mailer $mailer
     * @param DateTime $dateTime
     * @param ResourceConnection $resource
     */
    public function __construct(
        ReturnableItems $returnable,
        ItemValues $values,
        Returns $returns,
        Mailer $mailer,
        DateTime $dateTime,
        ResourceConnection $resource
    ) {
        $this->returnable = $returnable;
        $this->values = $values;
        $this->returns = $returns;
        $this->mailer = $mailer;
        $this->dateTime = $dateTime;
        $this->resource = $resource;
    }

    /**
     * Stores the return with its lines and tells the customer.
     *
     * @param OrderInterface $order
     * @param array<int,mixed> $lines Per order item id: qty and the fields.
     * @param string $comment
     * @param string $customEmail A second address for the emails.
     * @param bool $byAdmin
     * @return Rma
     * @throws ReturnException
     */
    public function create(
        OrderInterface $order,
        array $lines,
        string $comment,
        string $customEmail = '',
        bool $byAdmin = false
    ): Rma {
        if ($customEmail !== '') {
            if (!filter_var($customEmail, FILTER_VALIDATE_EMAIL)) {
                throw new ReturnException(__('Enter a valid email address.'));
            }
        }

        $items = $this->items($order, $lines);
        $rma = new Rma();
        $rma->orderId = (int) $order->getEntityId();
        $rma->orderIncrementId = (string) $order->getIncrementId();
        $rma->storeId = (int) $order->getStoreId();
        $rma->customerId = (int) $order->getCustomerId();
        $rma->customEmail = $customEmail;
        $rma->status = Status::PENDING;
        $rma->dateRequested = (string) $this->dateTime->gmtDate();
        $this->returns->transaction(function () use ($rma, $order, $items, $comment, $byAdmin) {
            $this->store($rma, $order, $items);
            $placed = (string) __('We placed your Return request.');
            $this->returns->addComment($rma->id, $placed, Status::PENDING, true);
            if (trim($comment) !== '') {
                $this->returns->addComment($rma->id, trim($comment), Status::PENDING, $byAdmin);
            }
        });

        $this->mailer->placed($rma);

        return $rma;
    }

    /**
     * The checked lines.
     *
     * @param OrderInterface $order
     * @param array<int,mixed> $lines
     * @return array<int, array{item: RmaItem, values: array<string, string>}>
     * @throws ReturnException
     */
    private function items(OrderInterface $order, array $lines): array
    {
        $allowed = $this->returnable->of($order);
        $items = [];
        foreach ($lines as $orderItemId => $line) {
            $qty = (float) ($line['qty'] ?? 0);
            if ($qty <= 0) {
                continue;
            }

            if (!isset($allowed[$orderItemId])) {
                throw new ReturnException(__('That quantity cannot be returned.'));
            }

            if ($qty > $allowed[$orderItemId]['qty']) {
                throw new ReturnException(__('That quantity cannot be returned.'));
            }

            $items[] = [
                'item' => $this->item($allowed[$orderItemId]['item'], $qty),
                'values' => $this->values->check((array) $line, $orderItemId),
            ];
        }

        if ($items === []) {
            throw new ReturnException(__('Enter a quantity for at least one item.'));
        }

        return $items;
    }

    /**
     * A new line from an ordered item.
     *
     * @param OrderItemInterface $ordered
     * @param float $qty
     * @return RmaItem
     * @throws ReturnException
     */
    private function item(OrderItemInterface $ordered, float $qty): RmaItem
    {
        if (!$ordered->getIsQtyDecimal()) {
            if (floor($qty) !== $qty) {
                throw new ReturnException(__('Enter whole quantities for %1.', $ordered->getName()));
            }
        }

        $item = new RmaItem();
        $item->orderItemId = (int) $ordered->getItemId();
        $item->qtyRequested = $qty;
        $item->decimal = (bool) $ordered->getIsQtyDecimal();
        $item->status = Status::PENDING;
        $item->name = (string) $ordered->getName();
        $item->sku = (string) $ordered->getSku();

        return $item;
    }

    /**
     * All rows of the return, or none.
     *
     * @param Rma $rma
     * @param OrderInterface $order
     * @param array<int,array{item:RmaItem,values:array<string,string>}> $items
     * @return void
     */
    private function store(Rma $rma, OrderInterface $order, array $items): void
    {
        $connection = $this->resource->getConnection();
        $connection->beginTransaction();
        try {
            $name = trim($order->getCustomerFirstname() . ' ' . $order->getCustomerLastname());
            if ($name === '') {
                if ($order->getBillingAddress()) {
                    $billing = $order->getBillingAddress();
                    $name = $billing->getFirstname() . ' ' . $billing->getLastname();
                }
            }

            $this->returns->create($rma, (string) $order->getCreatedAt(), $name);
            foreach ($items as $line) {
                $line['item']->rmaId = $rma->id;
                $this->returns->addItem($line['item']);
                $this->values->save($line['item']->id, $line['values']);
            }

            $connection->commit();
        } catch (\Exception $exception) {
            $connection->rollBack();

            throw $exception;
        }
    }
}
