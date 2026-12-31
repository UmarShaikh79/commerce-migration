<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Api;

/**
 * Reads attached files.
 */
interface AttachmentContentManagementInterface
{
    /**
     * Get the attachment content management interface.
     *
     * @param int[] $attachmentIds
     * @return \CommerceMigration\NegotiableQuote\Api\Data\AttachmentInterface[]
     */
    public function get(array $attachmentIds);
}
