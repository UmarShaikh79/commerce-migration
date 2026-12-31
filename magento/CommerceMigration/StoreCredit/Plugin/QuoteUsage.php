<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Plugin;

use Magento\Quote\Model\Quote;

/**
 * An emptied cart stops using store credit.
 */
class QuoteUsage
{
    /**
     * Runs after removeItem().
     *
     * @param Quote $subject
     * @param Quote $result
     * @return Quote
     */
    public function afterRemoveItem(Quote $subject, Quote $result): Quote
    {
        if ($result->getAllVisibleItems() === []) {
            $result->setData('use_customer_balance', 0);
        }

        return $result;
    }
}
