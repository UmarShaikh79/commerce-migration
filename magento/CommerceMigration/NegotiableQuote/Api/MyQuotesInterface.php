<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Api;

/**
 * The quotes of the signed in customer.
 */
interface MyQuotesInterface
{
    /**
     * Get quotes.
     *
     * @param int $customerId
     * @return mixed[]
     */
    public function getQuotes(int $customerId): array;

    /**
     * Accept the my quotes interface.
     *
     * @param int $customerId
     * @param int $quoteId
     * @return bool
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function accept(int $customerId, int $quoteId): bool;
}
