<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\GraphQl;

use CommerceMigration\Returns\Data\Rma;
use CommerceMigration\Returns\Data\Track;
use CommerceMigration\Returns\Model\Config;
use CommerceMigration\Returns\Model\ResourceModel\Returns;
use CommerceMigration\Returns\Service\ItemValues;
use CommerceMigration\Returns\Service\ReturnAddress;
use Magento\SalesGraphQl\Model\Formatter\Order as OrderFormatter;
use Magento\SalesGraphQl\Model\OrderItem\DataProvider as OrderItems;
use Magento\Sales\Api\OrderRepositoryInterface;

/**
 * A return as the GraphQL answer describes it.
 */
class Presenter
{
    private Returns $returns;

    private ItemValues $values;

    private ReturnAddress $address;

    private Config $config;

    private OrderRepositoryInterface $orders;

    private OrderFormatter $formatter;

    private OrderItems $orderItems;

    private Uid $uid;

    private StatusName $statusName;

    public function __construct(
        Returns $returns,
        ItemValues $values,
        ReturnAddress $address,
        Config $config,
        OrderRepositoryInterface $orders,
        OrderFormatter $formatter,
        OrderItems $orderItems,
        Uid $uid,
        StatusName $statusName
    ) {
        $this->returns = $returns;
        $this->values = $values;
        $this->address = $address;
        $this->config = $config;
        $this->orders = $orders;
        $this->formatter = $formatter;
        $this->orderItems = $orderItems;
        $this->uid = $uid;
        $this->statusName = $statusName;
    }

    public function present(Rma $rma): array
    {
        $order = $this->orders->get($rma->orderId);

        return [
            'uid' => $this->uid->encode($rma->id),
            'number' => $rma->incrementId,
            'order' => $this->formatter->format($order),
            'created_at' => $rma->dateRequested,
            'customer' => [
                'email' => $rma->customEmail ?: (string) $order->getCustomerEmail(),
                'firstname' => $order->getCustomerFirstname(),
                'lastname' => $order->getCustomerLastname(),
            ],
            'status' => $this->statusName->ofReturn($rma->status),
            'shipping' => ['address' => $this->address->parts($rma->storeId), 'tracks' => $this->tracks($rma)],
            'comments' => $this->comments($rma, trim($order->getCustomerFirstname() . ' '
                . $order->getCustomerLastname())),
            'items' => $this->items($rma),
            'available_shipping_carriers' => $this->carriers($rma->storeId),
        ];
    }

    public function orderItem(int $orderItemId): array
    {
        $this->orderItems->addOrderItemId($orderItemId);

        return $this->orderItems->getOrderItemById($orderItemId);
    }

    public function track(Track $track): array
    {
        return [
            'uid' => $this->uid->encode($track->id),
            'carrier' => ['uid' => $this->uid->encode($track->carrierCode), 'label' => $track->carrierTitle],
            'tracking_number' => $track->number,
        ];
    }

    private function tracks(Rma $rma): array
    {
        return array_map([$this, 'track'], $this->returns->tracks($rma->id));
    }

    private function carriers(int $storeId): array
    {
        $carriers = [];
        foreach ($this->config->carriers($storeId) as $code => $label) {
            $carriers[] = ['uid' => $this->uid->encode($code), 'label' => $label];
        }

        return $carriers;
    }

    private function comments(Rma $rma, string $customer): array
    {
        $comments = [];
        foreach ($this->returns->comments($rma->id, true) as $row) {
            $comments[] = [
                'uid' => $this->uid->encode($row['entity_id']),
                'created_at' => (string) $row['created_at'],
                'author_name' => (int) $row['is_admin'] ? (string) __('Customer Service') : $customer,
                'text' => (string) $row['comment'],
            ];
        }

        return $comments;
    }

    private function items(Rma $rma): array
    {
        $items = [];
        foreach ($this->returns->items($rma->id) as $item) {
            $fields = [];
            foreach ($this->values->shown($item->id) as $code => $value) {
                $fields[] = [
                    'uid' => $this->uid->encode($item->id . '/' . $code),
                    'label' => $value['label'],
                    'value' => (string) $value['text'],
                ];
            }

            $items[] = [
                'uid' => $this->uid->encode($item->id),
                'order_item' => $this->orderItem($item->orderItemId),
                'custom_attributes' => $fields,
                'request_quantity' => $item->qtyRequested,
                'quantity' => $item->qtyApproved ?? $item->qtyReturned ?? $item->qtyAuthorized ?? $item->qtyRequested,
                'status' => strtoupper($item->status),
            ];
        }

        return $items;
    }
}
