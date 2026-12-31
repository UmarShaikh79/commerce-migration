<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Api;

/**
 * Reads the messages of a quote.
 */
interface CommentLocatorInterface
{
    /**
     * Get list for quote.
     *
     * @param int $quoteId
     * @return \CommerceMigration\NegotiableQuote\Api\Data\CommentInterface[]
     */
    public function getListForQuote($quoteId);
}
