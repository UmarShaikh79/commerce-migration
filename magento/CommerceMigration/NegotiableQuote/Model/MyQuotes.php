<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Model;

use CommerceMigration\NegotiableQuote\Api\MyQuotesInterface;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use CommerceMigration\NegotiableQuote\Service\AccessService;
use CommerceMigration\NegotiableQuote\Service\BuyerService;

/**
 * The API side of quotes.
 */
class MyQuotes implements MyQuotesInterface
{
    /** @var \CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes */
    private Quotes $quotes;

    /** @var \CommerceMigration\NegotiableQuote\Service\BuyerService */
    private BuyerService $buyer;

    /** @var \CommerceMigration\NegotiableQuote\Service\AccessService */
    private AccessService $access;

    /**
     * Constructor.
     *
     * @param Quotes $quotes
     * @param BuyerService $buyer
     * @param AccessService $access
     */
    public function __construct(
        Quotes $quotes,
        BuyerService $buyer,
        AccessService $access
    ) {
        $this->quotes = $quotes;
        $this->buyer = $buyer;
        $this->access = $access;
    }

    /**
     * @inheritdoc
     */
    public function getQuotes(int $customerId): array
    {
        $list = [];
        foreach ($this->quotes->listed($this->access->visibleCustomerIds($customerId)) as $quote) {
            $list[] = [
                'id' => (int) $quote['entity_id'],
                'name' => (string) $quote['quote_name'],
                'status' => (string) $quote['status'],
                'grand_total' => (float) ($quote['negotiated_grand_total'] ?? $quote['grand_total']),
            ];
        }

        return $list;
    }

    /**
     * @inheritdoc
     */
    public function accept(int $customerId, int $quoteId): bool
    {
        $this->buyer->checkout($quoteId, $customerId);

        return true;
    }
}
