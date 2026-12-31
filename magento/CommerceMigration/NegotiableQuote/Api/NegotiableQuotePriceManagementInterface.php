<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Api;

/**
 * Prices open quotes again after catalog prices changed.
 */
interface NegotiableQuotePriceManagementInterface
{
    /**
     * Prices updated.
     *
     * @param int[] $quoteIds
     * @return bool
     */
    public function pricesUpdated(array $quoteIds);
}
