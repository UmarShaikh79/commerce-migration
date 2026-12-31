<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\Api;

use CommerceMigration\Returns\Api\Data\ReturnCommentInterface;
use Magento\Framework\DataObject;

/**
 * ReturnComment of the API.
 */
class ReturnCommentData extends DataObject implements ReturnCommentInterface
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
    public function getComment(): ?string
    {
        $value = $this->getData('comment');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setComment(string $comment)
    {
        return $this->setData('comment', $comment);
    }

    /**
     * @inheritDoc
     */
    public function getCreatedAt(): ?string
    {
        $value = $this->getData('created_at');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritDoc
     */
    public function setCreatedAt(string $createdAt)
    {
        return $this->setData('created_at', $createdAt);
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
    public function getAdmin(): ?bool
    {
        $value = $this->getData('admin');

        return $value === null ? null : (bool) $value;
    }

    /**
     * @inheritDoc
     */
    public function setAdmin(bool $admin)
    {
        return $this->setData('admin', $admin);
    }

    /**
     * @inheritDoc
     */
    public function getCustomerNotified(): ?bool
    {
        $value = $this->getData('customer_notified');

        return $value === null ? null : (bool) $value;
    }

    /**
     * @inheritDoc
     */
    public function setCustomerNotified(bool $customerNotified)
    {
        return $this->setData('customer_notified', $customerNotified);
    }

    /**
     * @inheritDoc
     */
    public function getVisibleOnFront(): ?bool
    {
        $value = $this->getData('visible_on_front');

        return $value === null ? null : (bool) $value;
    }

    /**
     * @inheritDoc
     */
    public function setVisibleOnFront(bool $visibleOnFront)
    {
        return $this->setData('visible_on_front', $visibleOnFront);
    }
}
