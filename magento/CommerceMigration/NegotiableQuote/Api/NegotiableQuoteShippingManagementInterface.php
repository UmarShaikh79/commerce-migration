<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Api;

/**
 * Chooses how a quote ships.
 */
interface NegotiableQuoteShippingManagementInterface
{
    /**
     * Set shipping method.
     *
     * @param int $quoteId
     * @param string $shippingMethod Carrier and method, as carrier_method.
     * @return bool
     */
    public function setShippingMethod($quoteId, $shippingMethod);
}
