<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Service;

use CommerceMigration\NegotiableQuote\Exception\QuoteException;

/**
 * Turns the seller's offer into one factor for every line.
 */
class PriceCalculator
{
    public const PERCENT_OFF = 1;
    public const AMOUNT_OFF = 2;
    public const NEW_TOTAL = 3;

    /**
     * The factor each unit price is multiplied by.
     *
     * @param int $type
     * @param float $value
     * @param float $total The total at the original prices.
     * @return float
     * @throws QuoteException
     */
    public function factor(int $type, float $value, float $total): float
    {
        if ($total <= 0) {
            throw new QuoteException(__('The offer cannot be calculated.'));
        }

        if ($value < 0) {
            throw new QuoteException(__('The offer cannot be calculated.'));
        }

        $targets = [
            self::PERCENT_OFF => $total * (100 - $value) / 100,
            self::AMOUNT_OFF => $total - $value,
            self::NEW_TOTAL => $value,
        ];
        if (!isset($targets[$type])) {
            throw new QuoteException(__('The offer must lower the price and leave something to pay.'));
        }

        if ($targets[$type] <= 0) {
            throw new QuoteException(__('The offer must lower the price and leave something to pay.'));
        }

        if ($targets[$type] > $total) {
            throw new QuoteException(__('The offer must lower the price and leave something to pay.'));
        }

        return $targets[$type] / $total;
    }
}
