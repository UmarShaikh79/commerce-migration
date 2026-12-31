<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Api;

/**
 * The Commerce company API.
 */
interface CompanyApiInterface
{
    /**
     * One company.
     *
     * @param int $companyId
     * @return \CommerceMigration\Company\Api\Data\CompanyRecordInterface
     */
    public function get(int $companyId);

    /**
     * Companies matching the criteria.
     *
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \CommerceMigration\Company\Api\Data\CompanyRecordSearchResultsInterface
     */
    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria);

    /**
     * Creates a company, or changes one.
     *
     * @param \CommerceMigration\Company\Api\Data\CompanyRecordInterface $company
     * @param int $companyId
     * @return \CommerceMigration\Company\Api\Data\CompanyRecordInterface
     */
    public function save(\CommerceMigration\Company\Api\Data\CompanyRecordInterface $company, int $companyId = 0);

    /**
     * Removes a company.
     *
     * @param int $companyId
     * @return bool
     */
    public function delete(int $companyId);
}
