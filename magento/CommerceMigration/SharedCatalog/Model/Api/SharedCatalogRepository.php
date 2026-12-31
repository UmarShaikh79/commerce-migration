<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Model\Api;

use CommerceMigration\SharedCatalog\Api\Data\SharedCatalogInterface;
use CommerceMigration\SharedCatalog\Api\Data\SharedCatalogInterfaceFactory;
use CommerceMigration\SharedCatalog\Api\Data\SharedCatalogSearchResultsInterfaceFactory;
use CommerceMigration\SharedCatalog\Api\SharedCatalogRepositoryInterface;
use CommerceMigration\SharedCatalog\Model\ResourceModel\Catalog;
use CommerceMigration\SharedCatalog\Service\CatalogFinder;
use CommerceMigration\SharedCatalog\Service\CatalogService;
use CommerceMigration\SharedCatalog\Service\CustomerGroupService;
use Magento\Framework\Api\SearchCriteriaInterface;

/**
 * Shared catalogs for REST and other code.
 */
class SharedCatalogRepository implements SharedCatalogRepositoryInterface
{
    /** @var CatalogService */
    private CatalogService $service;

    /** @var CatalogFinder */
    private CatalogFinder $finder;

    /** @var Catalog */
    private Catalog $catalogs;

    /** @var CustomerGroupService */
    private CustomerGroupService $groups;

    /** @var SharedCatalogInterfaceFactory */
    private SharedCatalogInterfaceFactory $factory;

    /** @var SharedCatalogSearchResultsInterfaceFactory */
    private SharedCatalogSearchResultsInterfaceFactory $results;

    /**
     * Constructor.
     *
     * @param CatalogService $service
     * @param CatalogFinder $finder
     * @param Catalog $catalogs
     * @param CustomerGroupService $groups
     * @param SharedCatalogInterfaceFactory $factory
     * @param SharedCatalogSearchResultsInterfaceFactory $results
     */
    public function __construct(
        CatalogService $service,
        CatalogFinder $finder,
        Catalog $catalogs,
        CustomerGroupService $groups,
        SharedCatalogInterfaceFactory $factory,
        SharedCatalogSearchResultsInterfaceFactory $results
    ) {
        $this->service = $service;
        $this->finder = $finder;
        $this->catalogs = $catalogs;
        $this->groups = $groups;
        $this->factory = $factory;
        $this->results = $results;
    }

    /**
     * @inheritdoc
     */
    public function save(SharedCatalogInterface $sharedCatalog)
    {
        return $this->service->save($sharedCatalog);
    }

    /**
     * @inheritdoc
     */
    public function get($sharedCatalogId)
    {
        return $this->data($this->finder->get((int) $sharedCatalogId));
    }

    /**
     * @inheritdoc
     */
    public function getList(SearchCriteriaInterface $searchCriteria)
    {
        [$rows, $total] = $this->catalogs->search($searchCriteria);
        $results = $this->results->create();
        $results->setSearchCriteria($searchCriteria);
        $results->setItems(array_map([$this, 'data'], $rows));
        $results->setTotalCount($total);

        return $results;
    }

    /**
     * @inheritdoc
     */
    public function deleteById($sharedCatalogId)
    {
        $this->service->delete((int) $sharedCatalogId);

        return true;
    }

    /**
     * Data the shared catalog repository.
     *
     * @param array<string,mixed> $row
     * @return SharedCatalogInterface
     */
    public function data(array $row): SharedCatalogInterface
    {
        $data = $this->factory->create();
        $data->setData($row);
        $data->setTaxClassId($this->groups->taxClassOf((int) $row['customer_group_id']));

        return $data;
    }
}
