<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Model\Api;

use CommerceMigration\NegotiableQuote\Api\AttachmentContentManagementInterface;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use CommerceMigration\NegotiableQuote\Service\AttachmentService;

/**
 * Attached files for the API.
 */
class AttachmentContent implements AttachmentContentManagementInterface
{
    /** @var Quotes */
    private Quotes $quotes;

    /** @var AttachmentService */
    private AttachmentService $attachments;

    /** @var AttachmentFactory */
    private AttachmentFactory $factory;

    /**
     * Constructor.
     *
     * @param Quotes $quotes
     * @param AttachmentService $attachments
     * @param AttachmentFactory $factory
     */
    public function __construct(
        Quotes $quotes,
        AttachmentService $attachments,
        AttachmentFactory $factory
    ) {
        $this->quotes = $quotes;
        $this->attachments = $attachments;
        $this->factory = $factory;
    }

    /**
     * Get the attachment content.
     *
     * @param int[] $attachmentIds
     * @return \CommerceMigration\NegotiableQuote\Api\Data\AttachmentInterface[]
     */
    public function get(array $attachmentIds)
    {
        $list = [];
        foreach ($this->quotes->attachmentsById(array_map('intval', $attachmentIds)) as $row) {
            $list[] = $this->factory->create()
                ->setName((string) $row['file_name'])
                ->setType((string) $row['file_type'])
                ->setBase64EncodedData(base64_encode($this->attachments->content($row)));
        }

        return $list;
    }
}
