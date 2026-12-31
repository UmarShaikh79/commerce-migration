<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Plugin;

use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use Magento\Quote\Model\Quote\Address;

/**
 * Charges the shipping price the store proposed on the quote.
 */
class ProposedShipping
{
    /** @var Quotes */
    private Quotes $quotes;

    /**
     * Constructor.
     *
     * @param Quotes $quotes
     */
    public function __construct(
        Quotes $quotes
    ) {
        $this->quotes = $quotes;
    }

    /**
     * Runs after collectShippingRates().
     *
     * @param Address $subject
     * @param Address $result
     * @return Address
     */
    public function afterCollectShippingRates(Address $subject, $result)
    {
        $quoteId = (int) ($subject->getQuote() ? $subject->getQuote()->getId() : 0);
        $quote = $quoteId ? $this->quotes->find($quoteId) : [];
        if (($quote['shipping_price'] ?? null) === null) {
            return $result;
        }

        foreach ($subject->getShippingRatesCollection() as $rate) {
            $rate->setPrice((float) $quote['shipping_price']);
        }

        return $result;
    }
}
