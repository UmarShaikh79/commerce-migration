<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Api;

/**
 * History over the API.
 */
interface CreditHistoryManagementInterface
{
    /**
     * Entries matching the criteria.
     *
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \CommerceMigration\CompanyCredit\Api\Data\HistorySearchResultsInterface
     */
    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria);

    /**
     * Correct a payment received.
     *
     * @param int $historyId
     * @param string|null $purchaseOrder
     * @param string|null $comment
     * @return bool
     */
    public function update($historyId, $purchaseOrder = null, $comment = null);
}
