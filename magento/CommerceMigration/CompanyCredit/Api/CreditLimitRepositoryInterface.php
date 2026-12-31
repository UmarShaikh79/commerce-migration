<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Api;

/**
 * Credit accounts over the API.
 */
interface CreditLimitRepositoryInterface
{
    /**
     * One account.
     *
     * @param int $creditId
     * @return \CommerceMigration\CompanyCredit\Api\Data\CreditLimitInterface
     */
    public function get($creditId);

    /**
     * Change an account.
     *
     * @param \CommerceMigration\CompanyCredit\Api\Data\CreditLimitInterface $creditLimit
     * @return \CommerceMigration\CompanyCredit\Api\Data\CreditLimitInterface
     */
    public function save(\CommerceMigration\CompanyCredit\Api\Data\CreditLimitInterface $creditLimit);

    /**
     * Accounts matching the criteria.
     *
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \CommerceMigration\CompanyCredit\Api\Data\CreditLimitSearchResultsInterface
     */
    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria);
}
