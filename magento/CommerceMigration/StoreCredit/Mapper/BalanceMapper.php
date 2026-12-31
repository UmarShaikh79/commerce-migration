<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Mapper;

use CommerceMigration\StoreCredit\Data\Balance;

/**
 * Turns a row of magento_customerbalance into a balance.
 */
class BalanceMapper
{
    /**
     * Map.
     *
     * @param array<string,mixed> $row Empty when there is no row.
     * @return Balance
     */
    public function map(array $row): Balance
    {
        return new Balance((int) ($row['balance_id'] ?? 0), (float) ($row['amount'] ?? 0));
    }
}
