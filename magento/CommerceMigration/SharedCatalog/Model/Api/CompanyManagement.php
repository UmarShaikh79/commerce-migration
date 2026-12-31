<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Model\Api;

use CommerceMigration\SharedCatalog\Api\CompanyManagementInterface;
use CommerceMigration\SharedCatalog\Service\CompanyAssignService;

/**
 * A catalog's companies for REST.
 */
class CompanyManagement implements CompanyManagementInterface
{
    /** @var CompanyAssignService */
    private CompanyAssignService $service;

    /**
     * Constructor.
     *
     * @param CompanyAssignService $service
     */
    public function __construct(
        CompanyAssignService $service
    ) {
        $this->service = $service;
    }

    /**
     * @inheritdoc
     */
    public function getCompanies($sharedCatalogId)
    {
        return (string) json_encode($this->service->assigned((int) $sharedCatalogId));
    }

    /**
     * @inheritdoc
     */
    public function assignCompanies($sharedCatalogId, array $companies)
    {
        $this->service->assign((int) $sharedCatalogId, $this->ids($companies));

        return true;
    }

    /**
     * @inheritdoc
     */
    public function unassignCompanies($sharedCatalogId, array $companies)
    {
        $this->service->unassign((int) $sharedCatalogId, $this->ids($companies));

        return true;
    }

    /**
     * Ids the company management.
     *
     * @param \CommerceMigration\Company\Api\Data\CompanyRecordInterface[] $companies
     * @return int[]
     */
    private function ids(array $companies): array
    {
        return array_map(static fn ($company) => (int) $company->getId(), $companies);
    }
}
