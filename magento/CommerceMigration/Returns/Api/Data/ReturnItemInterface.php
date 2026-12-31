<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Api\Data;

/**
 * One returnitem as the API shows it, with Commerce's field names.
 */
interface ReturnItemInterface
{
    /**
     * Value of entity_id.
     *
     * @return int|null
     */
    public function getEntityId(): ?int;

    /**
     * Sets entity_id.
     *
     * @param int $entityId
     * @return $this
     */
    public function setEntityId(int $entityId);

    /**
     * Value of rma_entity_id.
     *
     * @return int|null
     */
    public function getRmaEntityId(): ?int;

    /**
     * Sets rma_entity_id.
     *
     * @param int $rmaEntityId
     * @return $this
     */
    public function setRmaEntityId(int $rmaEntityId);

    /**
     * Value of order_item_id.
     *
     * @return int|null
     */
    public function getOrderItemId(): ?int;

    /**
     * Sets order_item_id.
     *
     * @param int $orderItemId
     * @return $this
     */
    public function setOrderItemId(int $orderItemId);

    /**
     * Value of qty_requested.
     *
     * @return float|null
     */
    public function getQtyRequested(): ?float;

    /**
     * Sets qty_requested.
     *
     * @param float $qtyRequested
     * @return $this
     */
    public function setQtyRequested(float $qtyRequested);

    /**
     * Value of qty_authorized.
     *
     * @return float|null
     */
    public function getQtyAuthorized(): ?float;

    /**
     * Sets qty_authorized.
     *
     * @param float $qtyAuthorized
     * @return $this
     */
    public function setQtyAuthorized(float $qtyAuthorized);

    /**
     * Value of qty_approved.
     *
     * @return float|null
     */
    public function getQtyApproved(): ?float;

    /**
     * Sets qty_approved.
     *
     * @param float $qtyApproved
     * @return $this
     */
    public function setQtyApproved(float $qtyApproved);

    /**
     * Value of qty_returned.
     *
     * @return float|null
     */
    public function getQtyReturned(): ?float;

    /**
     * Sets qty_returned.
     *
     * @param float $qtyReturned
     * @return $this
     */
    public function setQtyReturned(float $qtyReturned);

    /**
     * Value of reason.
     *
     * @return string|null
     */
    public function getReason(): ?string;

    /**
     * Sets reason.
     *
     * @param string $reason
     * @return $this
     */
    public function setReason(string $reason);

    /**
     * Value of condition.
     *
     * @return string|null
     */
    public function getCondition(): ?string;

    /**
     * Sets condition.
     *
     * @param string $condition
     * @return $this
     */
    public function setCondition(string $condition);

    /**
     * Value of resolution.
     *
     * @return string|null
     */
    public function getResolution(): ?string;

    /**
     * Sets resolution.
     *
     * @param string $resolution
     * @return $this
     */
    public function setResolution(string $resolution);

    /**
     * Value of status.
     *
     * @return string|null
     */
    public function getStatus(): ?string;

    /**
     * Sets status.
     *
     * @param string $status
     * @return $this
     */
    public function setStatus(string $status);
}
