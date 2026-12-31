<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Service;

use CommerceMigration\CategoryPermissions\Model\CacheCleaner;
use CommerceMigration\SharedCatalog\Api\Data\SharedCatalogInterface;
use CommerceMigration\SharedCatalog\Exception\CatalogException;
use CommerceMigration\SharedCatalog\Model\ResourceModel\Catalog;
use CommerceMigration\SharedCatalog\Model\ResourceModel\CategoryAccess;
use CommerceMigration\SharedCatalog\Model\ResourceModel\Companies;
use CommerceMigration\SharedCatalog\Model\ResourceModel\ProductItems;
use Magento\Authorization\Model\UserContextInterface;
use Magento\Store\Api\GroupRepositoryInterface as StoreGroups;

/**
 * Creating, changing, copying and removing shared catalogs.
 */
class CatalogService
{
    /** @var Catalog */
    private Catalog $catalogs;

    /** @var CatalogFinder */
    private CatalogFinder $finder;

    /** @var CustomerGroupService */
    private CustomerGroupService $groups;

    /** @var ProductItems */
    private ProductItems $items;

    /** @var CategoryAccess */
    private CategoryAccess $access;

    /** @var PermissionSync */
    private PermissionSync $sync;

    /** @var PriceService */
    private PriceService $prices;

    /** @var ProductService */
    private ProductService $products;

    /** @var CategoryService */
    private CategoryService $categories;

    /** @var CompanyAssignService */
    private CompanyAssignService $companyMoves;

    /** @var Companies */
    private Companies $companies;

    /** @var StoreGroups */
    private StoreGroups $storeGroups;

    /** @var UserContextInterface */
    private UserContextInterface $userContext;

    /** @var CacheCleaner */
    private CacheCleaner $cache;

    /**
     * Constructor.
     *
     * @param Catalog $catalogs
     * @param CatalogFinder $finder
     * @param CustomerGroupService $groups
     * @param ProductItems $items
     * @param CategoryAccess $access
     * @param PermissionSync $sync
     * @param PriceService $prices
     * @param ProductService $products
     * @param CategoryService $categories
     * @param CompanyAssignService $companyMoves
     * @param Companies $companies
     * @param StoreGroups $storeGroups
     * @param UserContextInterface $userContext
     * @param CacheCleaner $cache
     */
    public function __construct(
        Catalog $catalogs,
        CatalogFinder $finder,
        CustomerGroupService $groups,
        ProductItems $items,
        CategoryAccess $access,
        PermissionSync $sync,
        PriceService $prices,
        ProductService $products,
        CategoryService $categories,
        CompanyAssignService $companyMoves,
        Companies $companies,
        StoreGroups $storeGroups,
        UserContextInterface $userContext,
        CacheCleaner $cache
    ) {
        $this->catalogs = $catalogs;
        $this->finder = $finder;
        $this->groups = $groups;
        $this->items = $items;
        $this->access = $access;
        $this->sync = $sync;
        $this->prices = $prices;
        $this->products = $products;
        $this->categories = $categories;
        $this->companyMoves = $companyMoves;
        $this->companies = $companies;
        $this->storeGroups = $storeGroups;
        $this->userContext = $userContext;
        $this->cache = $cache;
    }

    /** A customer group code holds no more. */
    private const NAME_LENGTH = 32;

    /**
     * Adds a catalog, with its customer group, or changes one.
     *
     * @param SharedCatalogInterface $data Fields left null keep what the catalog has.
     * @return int The catalog's id.
     * @throws CatalogException
     */
    public function save(SharedCatalogInterface $data): int
    {
        $catalogId = (int) $data->getId();
        $current = $catalogId ? $this->finder->get($catalogId) : [];
        $row = $this->row($data, $current);
        $public = $this->catalogs->publicCatalog();
        $row = $this->withGroup($data, $current, $row);
        $catalogId = $this->catalogs->save($catalogId, $row);
        if ($current === []) {
            $everything = $this->access->categoryIds(null);
            $this->sync->state($everything, [(int) $row['customer_group_id']], CategoryAccess::DENY);
        }
        $becamePublic = $row['type'] === Catalog::TYPE_PUBLIC
            && (int) ($public['entity_id'] ?? 0) !== $catalogId;
        if ($becamePublic) {
            $this->takeOver($catalogId, $public);
        }
        $this->cache->clean();

        return $catalogId;
    }

    /**
     * Removes a custom catalog with its products, prices and categories. The customer group stays.
     *
     * @param int $catalogId
     * @return void
     * @throws CatalogException
     */
    public function delete(int $catalogId): void
    {
        $catalog = $this->finder->get($catalogId);
        if ((int) $catalog['type'] === Catalog::TYPE_PUBLIC) {
            throw new CatalogException(__(
                'The public catalog cannot be deleted. Make another catalog the public one first.'
            ));
        }
        $groups = $this->finder->groups($catalog);
        $this->products->unassign($catalogId, $this->items->skus($groups[0]));
        $this->sync->withdraw($this->access->categoryIds(null), $groups);
        $this->access->forgetGroup($groups[0]);
        $this->catalogs->delete($catalogId);
        $this->cache->clean();
    }

    /**
     * A new catalog with the categories, products and prices of another.
     *
     * @param int $sourceId
     * @param SharedCatalogInterface $data
     * @return int
     */
    public function duplicate(int $sourceId, SharedCatalogInterface $data): int
    {
        $source = $this->finder->get($sourceId);
        $group = (int) $source['customer_group_id'];
        $data->setId(null);
        $data->setType(Catalog::TYPE_CUSTOM);
        $data->setStoreId($source['store_id'] === null ? null : (int) $source['store_id']);
        $data->setTaxClassId($data->getTaxClassId() ?: $this->groups->taxClassOf($group));
        $catalogId = $this->save($data);
        $skus = $this->items->skus($group);
        $categories = $this->categories->assigned($sourceId);
        if ($categories !== []) {
            $this->categories->assign($catalogId, $categories);
        }
        $this->products->assign($catalogId, $skus);
        $copyGroup = (int) $this->finder->get($catalogId)['customer_group_id'];
        $this->prices->copy($group, [$copyGroup], $skus);

        return $catalogId;
    }

    /**
     * Hands the guests, the companies and the default group from the old public catalog to the new one.
     *
     * @param int $catalogId
     * @param array<string,mixed> $former The public catalog until now, empty when there was none.
     * @return void
     */
    private function takeOver(int $catalogId, array $former): void
    {
        $guests = [CatalogFinder::GUESTS];
        $group = (int) $this->finder->get($catalogId)['customer_group_id'];
        if ($former !== []) {
            $formerGroup = (int) $former['customer_group_id'];
            $formerSkus = $this->items->skus(CatalogFinder::GUESTS);
            $this->prices->remove($guests, $formerSkus, false);
            $this->items->remove(CatalogFinder::GUESTS, $formerSkus);
            $this->catalogs->save((int) $former['entity_id'], ['type' => Catalog::TYPE_CUSTOM]);
            $this->companyMoves->move($this->companies->inGroup($formerGroup), $group);
        }
        $skus = $this->items->skus($group);
        $this->items->add(CatalogFinder::GUESTS, $skus);
        $this->prices->copy($group, $guests, $skus);
        $this->sync->state($this->access->categoryIds(null), $guests, CategoryAccess::DENY);
        $this->sync->state($this->access->allowed($group), $guests, CategoryAccess::ALLOW);
        $this->groups->makeDefault($group);
    }

    /**
     * The catalog row as it should be saved, checked.
     *
     * @param SharedCatalogInterface $data
     * @param array<string,mixed> $current
     * @return array<string, mixed>
     * @throws CatalogException
     */
    private function row(SharedCatalogInterface $data, array $current): array
    {
        $name = trim((string) ($data->getName() ?? $current['name'] ?? ''));
        $type = (int) ($data->getType() ?? $current['type'] ?? Catalog::TYPE_CUSTOM);
        $storeId = $data->getStoreId() ?? $current['store_id'] ?? null;
        $this->assertName($name, (int) ($current['entity_id'] ?? 0));
        if (!in_array($type, [Catalog::TYPE_CUSTOM, Catalog::TYPE_PUBLIC], true)) {
            throw new CatalogException(__('The catalog type is 0 for custom or 1 for public.'));
        }
        $this->assertNotDowngraded($current, $type);
        $checksTax = $current === [] ?: (bool) $data->getTaxClassId();
        if ($checksTax) {
            $this->groups->assertCustomerTaxClass((int) $data->getTaxClassId());
        }
        if ($storeId) {
            $this->storeGroups->get((int) $storeId);
        }

        return [
            'name' => $name,
            'description' => (string) ($data->getDescription() ?? $current['description'] ?? ''),
            'type' => $type,
            'store_id' => $storeId ? (int) $storeId : null,
        ];
    }

    /**
     * Assert name.
     *
     * @param string $name
     * @param int $catalogId
     * @return void
     * @throws CatalogException
     */
    private function assertName(string $name, int $catalogId): void
    {
        if ($name === '') {
            throw new CatalogException(__('Enter a name of at most %1 characters.', self::NAME_LENGTH));
        }

        if (mb_strlen($name) > self::NAME_LENGTH) {
            throw new CatalogException(__('Enter a name of at most %1 characters.', self::NAME_LENGTH));
        }
        $other = $this->catalogs->named($name);
        if ($other === []) {
            return;
        }

        if ((int) $other['entity_id'] === $catalogId) {
            return;
        }

        throw new CatalogException(__('A catalog named %1 already exists.', $name));
    }

    /**
     * Admin id.
     *
     * @return int|null
     */
    private function adminId(): ?int
    {
        $isAdmin = (int) $this->userContext->getUserType() === UserContextInterface::USER_TYPE_ADMIN;

        return $isAdmin ? (int) $this->userContext->getUserId() : null;
    }

    /**
     * Creates the customer group of a new catalog, or renames the one it has.
     *
     * @param SharedCatalogInterface $data
     * @param array<string,mixed> $current
     * @param array<string,mixed> $row
     * @return array<string, mixed>
     */
    private function withGroup(SharedCatalogInterface $data, array $current, array $row): array
    {
        if ($current !== []) {
            $this->groups->update((int) $current['customer_group_id'], $row['name'], $data->getTaxClassId());

            return $row;
        }

        $row['customer_group_id'] = $this->groups->create($row['name'], (int) $data->getTaxClassId());
        $row['created_by'] = $this->adminId();

        return $row;
    }

    /**
     * The public catalog stays public until another takes its place.
     *
     * @param array<string,mixed> $current
     * @param int $type
     * @return void
     * @throws CatalogException
     */
    private function assertNotDowngraded(array $current, int $type): void
    {
        if ($current === []) {
            return;
        }

        if ((int) $current['type'] !== Catalog::TYPE_PUBLIC) {
            return;
        }

        if ($type !== Catalog::TYPE_CUSTOM) {
            return;
        }

        throw new CatalogException(__(
            'You cannot convert a public catalog to a custom catalog. '
            . 'To replace it, change the type of another catalog to public.'
        ));
    }
}
