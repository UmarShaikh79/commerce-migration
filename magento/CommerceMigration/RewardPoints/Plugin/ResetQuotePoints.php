<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Plugin;

use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\TotalsCollector;

/**
 * What a cart uses is worked out again on each pass, so an old figure never stays on it.
 */
class ResetQuotePoints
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
        foreach (['reward_points_balance', 'reward_currency_amount', 'base_reward_currency_amount'] as $field) {
            $quote->setData($field, 0);
        }
    }
}
