<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Model\Api;

use CommerceMigration\NegotiableQuote\Api\CommentLocatorInterface;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;

/**
 * The messages of a quote for the API.
 */
class CommentLocator implements CommentLocatorInterface
{
    /** @var Quotes */
    private Quotes $quotes;

    /** @var CommentFactory */
    private CommentFactory $comments;

    /**
     * Constructor.
     *
     * @param Quotes $quotes
     * @param CommentFactory $comments
     */
    public function __construct(
        Quotes $quotes,
        CommentFactory $comments
    ) {
        $this->quotes = $quotes;
        $this->comments = $comments;
    }

    /**
     * Get list for quote.
     *
     * @param int $quoteId
     * @return \CommerceMigration\NegotiableQuote\Api\Data\CommentInterface[]
     */
    public function getListForQuote($quoteId)
    {
        $files = [];
        foreach ($this->quotes->attachments((int) $quoteId) as $file) {
            $files[(int) $file['comment_id']][] = (int) $file['attachment_id'];
        }

        $list = [];
        foreach ($this->quotes->comments((int) $quoteId) as $row) {
            $row['attachment_ids'] = implode(',', $files[(int) $row['entity_id']] ?? []);
            $list[] = $this->comments->create(['data' => $row]);
        }

        return $list;
    }
}
