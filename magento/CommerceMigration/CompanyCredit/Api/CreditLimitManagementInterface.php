<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Api;

/**
 * Account of one company.
 */
interface CreditLimitManagementInterface
{
    /**
     * Account of a company.
     *
     * @param int $companyId
     * @return \CommerceMigration\CompanyCredit\Api\Data\CreditLimitInterface
     */
    public function getCreditByCompanyId($companyId);
}
