<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Model\Api;

use CommerceMigration\CompanyCredit\Api\CreditHistoryManagementInterface;
use CommerceMigration\CompanyCredit\Data\Api\HistorySearchResults;
use CommerceMigration\CompanyCredit\Mapper\ApiMapper;
use CommerceMigration\CompanyCredit\Model\ResourceModel\Credit;
use CommerceMigration\CompanyCredit\Service\AdjustmentService;

/**
 * History over the API.
 */
class CreditHistoryManagement implements CreditHistoryManagementInterface
{
    /** @var Credit */
    private Credit $resource;

    /** @var ApiMapper */
    private ApiMapper $mapper;

    /** @var AdjustmentService */
    private AdjustmentService $adjustments;

    /**
     * Constructor.
     *
     * @param Credit $resource
     * @param ApiMapper $mapper
     * @param AdjustmentService $adjustments
     */
    public function __construct(
        Credit $resource,
        ApiMapper $mapper,
        AdjustmentService $adjustments
    ) {
        $this->resource = $resource;
        $this->mapper = $mapper;
        $this->adjustments = $adjustments;
    }

    /**
     * @inheritdoc
     */
    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria)
    {
        $found = $this->resource->search(true, $searchCriteria);
        $results = new HistorySearchResults();
        $results->setSearchCriteria($searchCriteria);
        $results->setItems(array_map([$this->mapper, 'history'], $found['items']));
        $results->setTotalCount($found['total']);

        return $results;
    }

    /**
     * @inheritdoc
     */
    public function update($historyId, $purchaseOrder = null, $comment = null)
    {
        $this->adjustments->correctReimbursement((int) $historyId, $purchaseOrder, $comment);

        return true;
    }
}
