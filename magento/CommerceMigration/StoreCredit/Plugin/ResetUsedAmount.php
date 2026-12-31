<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Plugin;

use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\TotalsCollector;

/**
 * The amount used is worked out again on each pass, so an old one never stays on the cart.
 */
class ResetUsedAmount
{
    /**
     * Runs before collect().
     *
     * @param TotalsCollector $subject
     * @param Quote $quote
     * @return void
     */
    public function beforeCollect(TotalsCollector $subject, Quote $quote): void
    {
        $quote->setData('customer_balance_amount_used', 0);
        $quote->setData('base_customer_bal_amount_used', 0);
    }
}
