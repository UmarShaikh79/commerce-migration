<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\Api;

use CommerceMigration\Returns\Api\Data\ReturnInterface;
use Magento\Framework\DataObject;

/**
 * Return of the API.
 */
class ReturnData extends DataObject implements ReturnInterface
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
    public function getIncrementId(): ?string
    {
        $value = $this->getData('increment_id');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setIncrementId(string $incrementId)
    {
        return $this->setData('increment_id', $incrementId);
    }

    /**
     * @inheritDoc
     */
    public function getOrderId(): ?int
    {
        $value = $this->getData('order_id');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritDoc
     */
    public function setOrderId(int $orderId)
    {
        return $this->setData('order_id', $orderId);
    }

    /**
     * @inheritDoc
     */
    public function getOrderIncrementId(): ?string
    {
        $value = $this->getData('order_increment_id');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setOrderIncrementId(string $orderIncrementId)
    {
        return $this->setData('order_increment_id', $orderIncrementId);
    }

    /**
     * @inheritDoc
     */
    public function getStoreId(): ?int
    {
        $value = $this->getData('store_id');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritDoc
     */
    public function setStoreId(int $storeId)
    {
        return $this->setData('store_id', $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getCustomerId(): ?int
    {
        $value = $this->getData('customer_id');

        return $value === null ? null : (int) $value;
    }

    /**
     * @inheritDoc
     */
    public function setCustomerId(int $customerId)
    {
        return $this->setData('customer_id', $customerId);
    }

    /**
     * @inheritDoc
     */
    public function getDateRequested(): ?string
    {
        $value = $this->getData('date_requested');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setDateRequested(string $dateRequested)
    {
        return $this->setData('date_requested', $dateRequested);
    }

    /**
     * @inheritDoc
     */
    public function getCustomerCustomEmail(): ?string
    {
        $value = $this->getData('customer_custom_email');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setCustomerCustomEmail(string $customerCustomEmail)
    {
        return $this->setData('customer_custom_email', $customerCustomEmail);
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

    /**
     * @inheritDoc
     */
    public function getItems(): ?array
    {
        $value = $this->getData('items');

        return $value === null ? null : $value;
    }

    /**
     * @inheritDoc
     */
    public function setItems(array $items)
    {
        return $this->setData('items', $items);
    }

    /**
     * @inheritDoc
     */
    public function getComments(): ?array
    {
        $value = $this->getData('comments');

        return $value === null ? null : $value;
    }

    /**
     * @inheritDoc
     */
    public function setComments(array $comments)
    {
        return $this->setData('comments', $comments);
    }

    /**
     * @inheritDoc
     */
    public function getTracks(): ?array
    {
        $value = $this->getData('tracks');

        return $value === null ? null : $value;
    }

    /**
     * @inheritDoc
     */
    public function setTracks(array $tracks)
    {
        return $this->setData('tracks', $tracks);
    }
}
