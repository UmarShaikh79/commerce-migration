<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Api\Data;

/**
 * One return as the API shows it, with Commerce's field names.
 */
interface ReturnInterface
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
     * Value of increment_id.
     *
     * @return string|null
     */
    public function getIncrementId(): ?string;

    /**
     * Sets increment_id.
     *
     * @param string $incrementId
     * @return $this
     */
    public function setIncrementId(string $incrementId);

    /**
     * Value of order_id.
     *
     * @return int|null
     */
    public function getOrderId(): ?int;

    /**
     * Sets order_id.
     *
     * @param int $orderId
     * @return $this
     */
    public function setOrderId(int $orderId);

    /**
     * Value of order_increment_id.
     *
     * @return string|null
     */
    public function getOrderIncrementId(): ?string;

    /**
     * Sets order_increment_id.
     *
     * @param string $orderIncrementId
     * @return $this
     */
    public function setOrderIncrementId(string $orderIncrementId);

    /**
     * Value of store_id.
     *
     * @return int|null
     */
    public function getStoreId(): ?int;

    /**
     * Sets store_id.
     *
     * @param int $storeId
     * @return $this
     */
    public function setStoreId(int $storeId);

    /**
     * Value of customer_id.
     *
     * @return int|null
     */
    public function getCustomerId(): ?int;

    /**
     * Sets customer_id.
     *
     * @param int $customerId
     * @return $this
     */
    public function setCustomerId(int $customerId);

    /**
     * Value of date_requested.
     *
     * @return string|null
     */
    public function getDateRequested(): ?string;

    /**
     * Sets date_requested.
     *
     * @param string $dateRequested
     * @return $this
     */
    public function setDateRequested(string $dateRequested);

    /**
     * Value of customer_custom_email.
     *
     * @return string|null
     */
    public function getCustomerCustomEmail(): ?string;

    /**
     * Sets customer_custom_email.
     *
     * @param string $customerCustomEmail
     * @return $this
     */
    public function setCustomerCustomEmail(string $customerCustomEmail);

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

    /**
     * Value of items.
     *
     * @return \CommerceMigration\Returns\Api\Data\ReturnItemInterface[]|null
     */
    public function getItems(): ?array;

    /**
     * Sets items.
     *
     * @param \CommerceMigration\Returns\Api\Data\ReturnItemInterface[] $items
     * @return $this
     */
    public function setItems(array $items);

    /**
     * Value of comments.
     *
     * @return \CommerceMigration\Returns\Api\Data\ReturnCommentInterface[]|null
     */
    public function getComments(): ?array;

    /**
     * Sets comments.
     *
     * @param \CommerceMigration\Returns\Api\Data\ReturnCommentInterface[] $comments
     * @return $this
     */
    public function setComments(array $comments);

    /**
     * Value of tracks.
     *
     * @return \CommerceMigration\Returns\Api\Data\ReturnTrackInterface[]|null
     */
    public function getTracks(): ?array;

    /**
     * Sets tracks.
     *
     * @param \CommerceMigration\Returns\Api\Data\ReturnTrackInterface[] $tracks
     * @return $this
     */
    public function setTracks(array $tracks);
}
