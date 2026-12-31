<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Service;

use CommerceMigration\NegotiableQuote\Exception\QuoteException;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use CommerceMigration\NegotiableQuote\Model\Status;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Model\Quote;

/**
 * Stops an order of a quote cart that differs from what was agreed.
 */
class OrderGuard
{
    /** @var Quotes */
    private Quotes $quotes;

    /** @var Status */
    private Status $status;

    /** @var ExpirationService */
    private ExpirationService $expiration;

    /** @var ItemEditor */
    private ItemEditor $editor;

    /** @var Json */
    private Json $json;

    /**
     * Constructor.
     *
     * @param Quotes $quotes
     * @param Status $status
     * @param ExpirationService $expiration
     * @param ItemEditor $editor
     * @param Json $json
     */
    public function __construct(
        Quotes $quotes,
        Status $status,
        ExpirationService $expiration,
        ItemEditor $editor,
        Json $json
    ) {
        $this->quotes = $quotes;
        $this->status = $status;
        $this->expiration = $expiration;
        $this->editor = $editor;
        $this->json = $json;
    }

    /**
     * Check the order guard.
     *
     * @param Quote $cart
     * @return void
     * @throws QuoteException
     */
    public function check(Quote $cart): void
    {
        $quote = $this->quotes->find((int) $cart->getId());
        if ($quote === []) {
            return;
        }

        if (!$this->status->buyerMay(Status::CHECKOUT, (string) $quote['status'])) {
            throw new QuoteException(__('This quote cannot be ordered now. Set it aside on the My Quotes page.'));
        }

        if ($quote['negotiated_price_type']) {
            if ($this->expiration->isExpired($quote)) {
                throw new QuoteException(__('The offer has expired. Set it aside on the My Quotes page.'));
            }
        }

        $snapshot = (array) $this->json->unserialize($quote['snapshot'] ?: '{}');
        $agreed = array_map('floatval', (array) ($snapshot['quantities'] ?? []));
        $present = $this->editor->quantities($cart);
        ksort($agreed);
        ksort($present);
        if ($agreed === []) {
            throw new QuoteException(
                __('The cart differs from the offer. Put the quantities back or ask for a new offer.')
            );
        }

        if ($agreed !== $present) {
            throw new QuoteException(
                __('The cart differs from the offer. Put the quantities back or ask for a new offer.')
            );
        }
    }
}
