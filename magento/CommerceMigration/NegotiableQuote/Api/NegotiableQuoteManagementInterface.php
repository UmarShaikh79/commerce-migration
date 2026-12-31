<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Api;

/**
 * Request, send and decline a quote.
 */
interface NegotiableQuoteManagementInterface
{
    /**
     * Turn a cart into a quote.
     *
     * @param int $quoteId
     * @param string $quoteName
     * @param string $comment
     * @param \CommerceMigration\NegotiableQuote\Api\Data\AttachmentInterface[] $files
     * @return bool
     */
    public function create($quoteId, $quoteName, $comment = '', array $files = []);

    /**
     * Send the quote to the buyer as it stands.
     *
     * @param int $quoteId
     * @param string $comment
     * @param \CommerceMigration\NegotiableQuote\Api\Data\AttachmentInterface[] $files
     * @return bool
     */
    public function adminSend($quoteId, $comment = '', array $files = []);

    /**
     * Decline the negotiable quote management interface.
     *
     * @param int $quoteId
     * @param string $reason
     * @return bool
     */
    public function decline($quoteId, $reason);
}
