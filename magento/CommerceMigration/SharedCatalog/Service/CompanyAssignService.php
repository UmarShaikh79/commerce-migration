<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Service;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\SharedCatalog\Exception\CatalogException;
use CommerceMigration\SharedCatalog\Model\ResourceModel\Catalog;
use CommerceMigration\SharedCatalog\Model\ResourceModel\Companies;
use Magento\Framework\Indexer\IndexerRegistry;

/**
 * Which companies buy from a catalog. A company is in a catalog by being in its customer group.
 */
class CompanyAssignService
{
    /** @var CatalogFinder */
    private CatalogFinder $finder;

    /** @var Catalog */
    private Catalog $catalogs;

    /** @var Companies */
    private Companies $companies;

    /** @var CompanyRepositoryInterface */
    private CompanyRepositoryInterface $repository;

    /** @var Member */
    private Member $members;

    /** @var IndexerRegistry */
    private IndexerRegistry $indexers;

    /**
     * Constructor.
     *
     * @param CatalogFinder $finder
     * @param Catalog $catalogs
     * @param Companies $companies
     * @param CompanyRepositoryInterface $repository
     * @param Member $members
     * @param IndexerRegistry $indexers
     */
    public function __construct(
        CatalogFinder $finder,
        Catalog $catalogs,
        Companies $companies,
        CompanyRepositoryInterface $repository,
        Member $members,
        IndexerRegistry $indexers
    ) {
        $this->finder = $finder;
        $this->catalogs = $catalogs;
        $this->companies = $companies;
        $this->repository = $repository;
        $this->members = $members;
        $this->indexers = $indexers;
    }

    /**
     * Assigned the company assign service.
     *
     * @param int $catalogId
     * @return int[]
     */
    public function assigned(int $catalogId): array
    {
        return $this->companies->inGroup((int) $this->finder->get($catalogId)['customer_group_id']);
    }

    /**
     * Assign the company assign service.
     *
     * @param int $catalogId
     * @param int[] $companyIds
     * @return void
     */
    public function assign(int $catalogId, array $companyIds): void
    {
        $this->move($companyIds, (int) $this->finder->get($catalogId)['customer_group_id']);
    }

    /**
     * Sends companies of this catalog back to the public one.
     *
     * @param int $catalogId
     * @param int[] $companyIds
     * @return void
     * @throws CatalogException
     */
    public function unassign(int $catalogId, array $companyIds): void
    {
        if ($companyIds === []) {
            return;
        }
        $catalog = $this->finder->get($catalogId);
        $public = $this->catalogs->publicCatalog();
        if ($public === []) {
            throw new CatalogException(__('You cannot unassign a company from the public shared catalog.'));
        }

        if ((int) $public['entity_id'] === $catalogId) {
            throw new CatalogException(__('You cannot unassign a company from the public shared catalog.'));
        }
        $here = $this->companies->inGroup((int) $catalog['customer_group_id']);
        $this->move(array_values(array_intersect($companyIds, $here)), (int) $public['customer_group_id']);
    }

    /**
     * Saving the company moves its users into the group as well.
     *
     * @param int[] $companyIds
     * @param int $groupId
     * @return void
     */
    public function move(array $companyIds, int $groupId): void
    {
        $moved = false;
        foreach ($companyIds as $companyId) {
            $company = $this->repository->get((int) $companyId);
            if ((int) $company->getCustomerGroupId() === $groupId) {
                continue;
            }
            $company->setCustomerGroupId($groupId);
            $this->repository->save($company);
            $this->members->applyCustomerGroup((int) $companyId, $groupId);
            $moved = true;
        }
        if ($moved) {
            $this->indexers->get('customer_grid')->reindexAll();
        }
    }
}
