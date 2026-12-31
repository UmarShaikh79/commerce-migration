<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Api\Data;

/**
 * A message of a quote.
 */
interface CommentInterface
{
    /**
     * Get entity id.
     *
     * @return int
     */
    public function getEntityId(): int;

    /**
     * Get parent id.
     *
     * @return int
     */
    public function getParentId(): int;

    /**
     * Get creator type.
     *
     * @return int
     */
    public function getCreatorType(): int;

    /**
     * Get creator id.
     *
     * @return int
     */
    public function getCreatorId(): int;

    /**
     * Get comment.
     *
     * @return string
     */
    public function getComment(): string;

    /**
     * Get created at.
     *
     * @return string
     */
    public function getCreatedAt(): string;

    /**
     * Get attachment ids.
     *
     * @return string
     */
    public function getAttachmentIds(): string;
}
