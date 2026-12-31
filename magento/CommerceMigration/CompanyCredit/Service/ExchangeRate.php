<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Service;

use CommerceMigration\CompanyCredit\Exception\CreditException;
use Magento\Directory\Model\CurrencyFactory;

/**
 * Exchange rates between a credit currency and an operation currency.
 */
class ExchangeRate
{
    /** @var CurrencyFactory */
    private CurrencyFactory $currencyFactory;

    /**
     * Constructor.
     *
     * @param CurrencyFactory $currencyFactory
     */
    public function __construct(CurrencyFactory $currencyFactory)
    {
        $this->currencyFactory = $currencyFactory;
    }

    /**
     * Rate from one currency to another.
     *
     * @param string $from
     * @param string $to
     * @return float
     * @throws CreditException
     */
    public function get(string $from, string $to): float
    {
        $rate = $this->find($from, $to);
        if ($rate <= 0) {
            throw new CreditException(__('There is no exchange rate from %1 to %2.', $from, $to));
        }

        return $rate;
    }

    /**
     * Rate from one currency to another, zero when the store has none.
     *
     * @param string $from
     * @param string $to
     * @return float
     */
    public function find(string $from, string $to): float
    {
        if ($from === $to) {
            return 1.0;
        }

        return (float) $this->currencyFactory->create()->load($from)->getRate($to);
    }
}
