<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Model\Api;

use CommerceMigration\NegotiableQuote\Api\Data\CommentInterface;
use Magento\Framework\DataObject;

/**
 * A message of a quote.
 */
class Comment extends DataObject implements CommentInterface
{
    /**
     * Get entity id.
     *
     * @return int
     */
    public function getEntityId(): int
    {
        return (int) $this->getData('entity_id');
    }

    /**
     * Get parent id.
     *
     * @return int
     */
    public function getParentId(): int
    {
        return (int) $this->getData('parent_id');
    }

    /**
     * Get creator type.
     *
     * @return int
     */
    public function getCreatorType(): int
    {
        return (int) $this->getData('creator_type');
    }

    /**
     * Get creator id.
     *
     * @return int
     */
    public function getCreatorId(): int
    {
        return (int) $this->getData('creator_id');
    }

    /**
     * Get comment.
     *
     * @return string
     */
    public function getComment(): string
    {
        return (string) $this->getData('comment');
    }

    /**
     * Get created at.
     *
     * @return string
     */
    public function getCreatedAt(): string
    {
        return (string) $this->getData('created_at');
    }

    /**
     * Get attachment ids.
     *
     * @return string
     */
    public function getAttachmentIds(): string
    {
        return (string) $this->getData('attachment_ids');
    }
}
