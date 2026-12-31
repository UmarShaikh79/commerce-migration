<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\Api;

use CommerceMigration\Returns\Api\Data\ReturnItemInterface;
use Magento\Framework\DataObject;

/**
 * ReturnItem of the API.
 */
class ReturnItemData extends DataObject implements ReturnItemInterface
{
    /**
     * @inheritDoc
     */
    public function getEntityId(): ?int
    {
        $value = $this->getData('entity_id');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritDoc
     */
    public function setEntityId(int $entityId)
    {
        return $this->setData('entity_id', $entityId);
    }

    /**
     * @inheritDoc
     */
    public function getRmaEntityId(): ?int
    {
        $value = $this->getData('rma_entity_id');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritDoc
     */
    public function setRmaEntityId(int $rmaEntityId)
    {
        return $this->setData('rma_entity_id', $rmaEntityId);
    }

    /**
     * @inheritDoc
     */
    public function getOrderItemId(): ?int
    {
        $value = $this->getData('order_item_id');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritDoc
     */
    public function setOrderItemId(int $orderItemId)
    {
        return $this->setData('order_item_id', $orderItemId);
    }

    /**
     * @inheritDoc
     */
    public function getQtyRequested(): ?float
    {
        $value = $this->getData('qty_requested');

        return $value === null ? null : (float) $value;
    }

    /**
     * @inheritDoc
     */
    public function setQtyRequested(float $qtyRequested)
    {
        return $this->setData('qty_requested', $qtyRequested);
    }

    /**
     * @inheritDoc
     */
    public function getQtyAuthorized(): ?float
    {
        $value = $this->getData('qty_authorized');

        return $value === null ? null : (float) $value;
    }

    /**
     * @inheritDoc
     */
    public function setQtyAuthorized(float $qtyAuthorized)
    {
        return $this->setData('qty_authorized', $qtyAuthorized);
    }

    /**
     * @inheritDoc
     */
    public function getQtyApproved(): ?float
    {
        $value = $this->getData('qty_approved');

        return $value === null ? null : (float) $value;
    }

    /**
     * @inheritDoc
     */
    public function setQtyApproved(float $qtyApproved)
    {
        return $this->setData('qty_approved', $qtyApproved);
    }

    /**
     * @inheritDoc
     */
    public function getQtyReturned(): ?float
    {
        $value = $this->getData('qty_returned');

        return $value === null ? null : (float) $value;
    }

    /**
     * @inheritDoc
     */
    public function setQtyReturned(float $qtyReturned)
    {
        return $this->setData('qty_returned', $qtyReturned);
    }

    /**
     * @inheritDoc
     */
    public function getReason(): ?string
    {
        $value = $this->getData('reason');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setReason(string $reason)
    {
        return $this->setData('reason', $reason);
    }

    /**
     * @inheritDoc
     */
    public function getCondition(): ?string
    {
        $value = $this->getData('condition');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setCondition(string $condition)
    {
        return $this->setData('condition', $condition);
    }

    /**
     * @inheritDoc
     */
    public function getResolution(): ?string
    {
        $value = $this->getData('resolution');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setResolution(string $resolution)
    {
        return $this->setData('resolution', $resolution);
    }

    /**
     * @inheritDoc
     */
    public function getStatus(): ?string
    {
        $value = $this->getData('status');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setStatus(string $status)
    {
        return $this->setData('status', $status);
    }
}
