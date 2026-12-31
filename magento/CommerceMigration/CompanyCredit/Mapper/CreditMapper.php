<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Mapper;

use CommerceMigration\CompanyCredit\Data\Credit;

/**
 * Turns a row of company_credit into data.
 */
class CreditMapper
{
    /**
     * Map.
     *
     * @param array $row
     * @return Credit
     */
    public function map(array $row): Credit
    {
        if ($row === []) {
            return new Credit();
        }

        return new Credit(
            (int) $row['entity_id'],
            $row['credit_limit'] === null ? null : (float) $row['credit_limit'],
            (float) $row['balance'],
            (string) $row['currency_code'],
            (bool) $row['exceed_limit']
        );
    }
}
