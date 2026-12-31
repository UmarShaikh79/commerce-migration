<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\ViewModel;

use CommerceMigration\CategoryPermissions\ViewModel\CategoryTree;
use CommerceMigration\SharedCatalog\Model\ResourceModel\Catalog;
use CommerceMigration\SharedCatalog\Model\ResourceModel\Companies;
use CommerceMigration\SharedCatalog\Service\CatalogFinder;
use CommerceMigration\SharedCatalog\Service\CategoryService;
use CommerceMigration\SharedCatalog\Service\CustomerGroupService;
use CommerceMigration\SharedCatalog\Service\ProductService;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Tax\Model\TaxClass\Source\Customer as TaxClasses;

/**
 * What the admin screens show.
 */
class Screen implements ArgumentInterface
{
    /** @var Catalog */
    private Catalog $catalogs;

    /** @var CatalogFinder */
    private CatalogFinder $finder;

    /** @var CategoryService */
    private CategoryService $categories;

    /** @var ProductService */
    private ProductService $products;

    /** @var Companies */
    private Companies $companies;

    /** @var CustomerGroupService */
    private CustomerGroupService $groups;

    /** @var CategoryTree */
    private CategoryTree $tree;

    /** @var TaxClasses */
    private TaxClasses $taxClasses;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var RequestInterface */
    private RequestInterface $request;

    /**
     * Constructor.
     *
     * @param Catalog $catalogs
     * @param CatalogFinder $finder
     * @param CategoryService $categories
     * @param ProductService $products
     * @param Companies $companies
     * @param CustomerGroupService $groups
     * @param CategoryTree $tree
     * @param TaxClasses $taxClasses
     * @param StoreManagerInterface $storeManager
     * @param RequestInterface $request
     */
    public function __construct(
        Catalog $catalogs,
        CatalogFinder $finder,
        CategoryService $categories,
        ProductService $products,
        Companies $companies,
        CustomerGroupService $groups,
        CategoryTree $tree,
        TaxClasses $taxClasses,
        StoreManagerInterface $storeManager,
        RequestInterface $request
    ) {
        $this->catalogs = $catalogs;
        $this->finder = $finder;
        $this->categories = $categories;
        $this->products = $products;
        $this->companies = $companies;
        $this->groups = $groups;
        $this->tree = $tree;
        $this->taxClasses = $taxClasses;
        $this->storeManager = $storeManager;
        $this->request = $request;
    }

    /**
     * Get catalogs.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCatalogs(): array
    {
        return $this->catalogs->all();
    }

    /**
     * The catalog being edited, with its tax class; empty for a new one.
     *
     * @return array<string, mixed>
     */
    public function getCatalog(): array
    {
        $catalogId = (int) $this->request->getParam('entity_id');
        if ($catalogId === 0) {
            return [];
        }
        $catalog = $this->finder->get($catalogId);
        $catalog['tax_class_id'] = $this->groups->taxClassOf((int) $catalog['customer_group_id']);

        return $catalog;
    }

    /**
     * Get category options.
     *
     * @return array<int, string> Every category, indented.
     */
    public function getCategoryOptions(): array
    {
        return $this->tree->getOptions();
    }

    /**
     * Get assigned categories.
     *
     * @param int $catalogId
     * @return int[]
     */
    public function getAssignedCategories(int $catalogId): array
    {
        return $this->categories->assigned($catalogId);
    }

    /**
     * Get skus.
     *
     * @param int $catalogId
     * @return string[]
     */
    public function getSkus(int $catalogId): array
    {
        return $this->products->skus($catalogId);
    }

    /**
     * Get companies.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCompanies(): array
    {
        return $this->companies->all();
    }

    /**
     * Get tax classes.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getTaxClasses(): array
    {
        return $this->taxClasses->getAllOptions();
    }

    /**
     * Get store groups.
     *
     * @return array<int, string> Store group id => name.
     */
    public function getStoreGroups(): array
    {
        $names = [];
        foreach ($this->storeManager->getGroups() as $group) {
            $names[(int) $group->getId()] = (string) $group->getName();
        }

        return $names;
    }
}
