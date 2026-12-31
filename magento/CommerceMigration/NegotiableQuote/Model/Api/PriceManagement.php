<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Model\Api;

use CommerceMigration\NegotiableQuote\Api\NegotiableQuotePriceManagementInterface;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use CommerceMigration\NegotiableQuote\Model\Status;
use CommerceMigration\NegotiableQuote\Service\ItemEditor;
use CommerceMigration\NegotiableQuote\Service\OfferPricer;
use Magento\Quote\Api\CartRepositoryInterface;

/**
 * Takes the catalog's current prices into open quotes.
 */
class PriceManagement implements NegotiableQuotePriceManagementInterface
{
    /** @var Quotes */
    private Quotes $quotes;

    /** @var Status */
    private Status $status;

    /** @var ItemEditor */
    private ItemEditor $editor;

    /** @var OfferPricer */
    private OfferPricer $pricer;

    /** @var CartRepositoryInterface */
    private CartRepositoryInterface $carts;

    /**
     * Constructor.
     *
     * @param Quotes $quotes
     * @param Status $status
     * @param ItemEditor $editor
     * @param OfferPricer $pricer
     * @param CartRepositoryInterface $carts
     */
    public function __construct(
        Quotes $quotes,
        Status $status,
        ItemEditor $editor,
        OfferPricer $pricer,
        CartRepositoryInterface $carts
    ) {
        $this->quotes = $quotes;
        $this->status = $status;
        $this->editor = $editor;
        $this->pricer = $pricer;
        $this->carts = $carts;
    }

    /**
     * Only quotes waiting for the store change; an offer the buyer holds stays as sent.
     *
     * @param int[] $quoteIds
     * @return bool
     */
    public function pricesUpdated(array $quoteIds)
    {
        foreach (array_map('intval', $quoteIds) as $quoteId) {
            $quote = $this->quotes->find($quoteId);
            if ($quote === []) {
                continue;
            }

            if (!$this->status->sellerMay(Status::SEND, (string) $quote['status'])) {
                continue;
            }

            $this->reprice($quoteId, (int) $quote['negotiated_price_type'], (float) $quote['negotiated_price_value']);
        }

        return true;
    }

    /**
     * Reprice the price management.
     *
     * @param int $quoteId
     * @param int $type
     * @param float $value
     * @return void
     */
    private function reprice(int $quoteId, int $type, float $value): void
    {
        $cart = $this->carts->get($quoteId);
        $cart->setIsActive(false);
        $this->pricer->price($cart, 0, 0.0);
        $this->quotes->replaceOriginalPrices($this->editor->prices($cart));
        $totals = $this->pricer->price($cart, $type, $value);
        $negotiated = $type ? $totals['negotiated'] : null;
        $baseNegotiated = $type ? $totals['base_negotiated'] : null;
        $this->quotes->update(
            $quoteId,
            [
                'original_total_price' => $totals['original'],
                'base_original_total_price' => $totals['base_original'],
                'negotiated_total_price' => $negotiated,
                'base_negotiated_total_price' => $baseNegotiated,
            ],
            [
                'grand_total' => $totals['original'],
                'base_grand_total' => $totals['base_original'],
                'negotiated_grand_total' => $negotiated,
                'base_negotiated_grand_total' => $baseNegotiated,
            ]
        );
    }
}
