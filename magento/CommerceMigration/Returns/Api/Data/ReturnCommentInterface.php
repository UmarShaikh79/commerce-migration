<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Api\Data;

/**
 * One returncomment as the API shows it, with Commerce's field names.
 */
interface ReturnCommentInterface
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
     * Value of comment.
     *
     * @return string|null
     */
    public function getComment(): ?string;

    /**
     * Sets comment.
     *
     * @param string $comment
     * @return $this
     */
    public function setComment(string $comment);

    /**
     * Value of created_at.
     *
     * @return string|null
     */
    public function getCreatedAt(): ?string;

    /**
     * Sets created_at.
     *
     * @param string $createdAt
     * @return $this
     */
    public function setCreatedAt(string $createdAt);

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
     * Value of admin.
     *
     * @return bool|null
     */
    public function getAdmin(): ?bool;

    /**
     * Sets admin.
     *
     * @param bool $admin
     * @return $this
     */
    public function setAdmin(bool $admin);

    /**
     * Value of customer_notified.
     *
     * @return bool|null
     */
    public function getCustomerNotified(): ?bool;

    /**
     * Sets customer_notified.
     *
     * @param bool $customerNotified
     * @return $this
     */
    public function setCustomerNotified(bool $customerNotified);

    /**
     * Value of visible_on_front.
     *
     * @return bool|null
     */
    public function getVisibleOnFront(): ?bool;

    /**
     * Sets visible_on_front.
     *
     * @param bool $visibleOnFront
     * @return $this
     */
    public function setVisibleOnFront(bool $visibleOnFront);
}
