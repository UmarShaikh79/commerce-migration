<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Mapper;

use CommerceMigration\CompanyCredit\Data\Api\CreditLimit;
use CommerceMigration\CompanyCredit\Data\Api\History;

/**
 * Database rows to the API objects.
 */
class ApiMapper
{
    /**
     * Account row.
     *
     * @param array $row
     * @return CreditLimit
     */
    public function limit(array $row): CreditLimit
    {
        $row['id'] = $row['entity_id'];
        $row['available_limit'] = round((float) $row['credit_limit'] + (float) $row['balance'], 4);

        return new CreditLimit($row);
    }

    /**
     * History row.
     *
     * @param array $row
     * @return History
     */
    public function history(array $row): History
    {
        $row['id'] = $row['entity_id'];
        $row['available_limit'] = $row['available_credit'];

        return new History($row);
    }
}
