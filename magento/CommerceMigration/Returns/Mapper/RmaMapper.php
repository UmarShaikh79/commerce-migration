<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Mapper;

use CommerceMigration\Returns\Data\Rma;
use CommerceMigration\Returns\Data\RmaItem;
use CommerceMigration\Returns\Data\Track;

/**
 * Database rows to data objects.
 */
class RmaMapper
{
    /**
     * A return.
     *
     * @param array<string,mixed> $row
     * @return Rma
     */
    public function rma(array $row): Rma
    {
        $rma = new Rma();
        $rma->id = (int) $row['entity_id'];
        $rma->incrementId = (string) $row['increment_id'];
        $rma->orderId = (int) $row['order_id'];
        $rma->orderIncrementId = (string) $row['order_increment_id'];
        $rma->storeId = (int) $row['store_id'];
        $rma->customerId = (int) $row['customer_id'];
        $rma->customEmail = (string) ($row['customer_custom_email'] ?? '');
        $rma->status = (string) $row['status'];
        $rma->dateRequested = (string) $row['date_requested'];

        return $rma;
    }

    /**
     * A line.
     *
     * @param array<string,mixed> $row
     * @return RmaItem
     */
    public function item(array $row): RmaItem
    {
        $item = new RmaItem();
        $item->id = (int) $row['entity_id'];
        $item->rmaId = (int) $row['rma_entity_id'];
        $item->orderItemId = (int) $row['order_item_id'];
        $item->qtyRequested = (float) $row['qty_requested'];
        $item->qtyAuthorized = $row['qty_authorized'] === null ? null : (float) $row['qty_authorized'];
        $item->qtyReturned = $row['qty_returned'] === null ? null : (float) $row['qty_returned'];
        $item->qtyApproved = $row['qty_approved'] === null ? null : (float) $row['qty_approved'];
        $item->decimal = (bool) $row['is_qty_decimal'];
        $item->status = (string) $row['status'];
        $item->name = (string) $row['product_name'];
        $item->sku = (string) $row['product_sku'];

        return $item;
    }

    /**
     * A parcel.
     *
     * @param array<string,mixed> $row
     * @return Track
     */
    public function track(array $row): Track
    {
        $track = new Track();
        $track->id = (int) $row['entity_id'];
        $track->rmaId = (int) $row['rma_entity_id'];
        $track->number = (string) $row['track_number'];
        $track->carrierCode = (string) $row['carrier_code'];
        $track->carrierTitle = (string) $row['carrier_title'];
        $track->byAdmin = (bool) $row['is_admin'];

        return $track;
    }
}
