<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Service;

use CommerceMigration\CategoryPermissions\Data\Access;
use CommerceMigration\CategoryPermissions\Model\Config;
use CommerceMigration\CategoryPermissions\Model\ResourceModel\Permissions;
use Magento\Catalog\Model\ResourceModel\Product\Collection;
use Magento\Framework\Registry;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Answers what the visitor may see and buy.
 */
class AccessService
{
    /** @var Config */
    private Config $config;

    /** @var Permissions */
    private Permissions $permissions;

    /** @var PermissionResolver */
    private PermissionResolver $resolver;

    /** @var GroupResolver */
    private GroupResolver $groups;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var Registry */
    private Registry $registry;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param Permissions $permissions
     * @param PermissionResolver $resolver
     * @param GroupResolver $groups
     * @param StoreManagerInterface $storeManager
     * @param Registry $registry
     */
    public function __construct(
        Config $config,
        Permissions $permissions,
        PermissionResolver $resolver,
        GroupResolver $groups,
        StoreManagerInterface $storeManager,
        Registry $registry
    ) {
        $this->config = $config;
        $this->permissions = $permissions;
        $this->resolver = $resolver;
        $this->groups = $groups;
        $this->storeManager = $storeManager;
        $this->registry = $registry;
    }

    /** @var array<string, mixed> */
    private array $known = [];

    /**
     * Whether anything is filtered for this request.
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->config->isEnabled() && !$this->groups->isStaff();
    }

    /**
     * What may be done in a category.
     *
     * @param int $categoryId
     * @return Access
     */
    public function category(int $categoryId): Access
    {
        if (!$this->config->isEnabled()) {
            return new Access();
        }

        $groupId = $this->groups->get();
        $storeId = $this->storeId(null);

        return $this->resolver->category(
            $this->entries($groupId, $storeId)[$categoryId] ?? null,
            $this->fallback($groupId, $storeId)
        );
    }

    /**
     * Categories the visitor may not browse.
     *
     * @return int[]
     */
    public function hiddenCategoryIds(): array
    {
        if (!$this->config->isEnabled()) {
            return [];
        }

        $groupId = $this->groups->get();
        $storeId = $this->storeId(null);
        $entries = $this->entries($groupId, $storeId);
        $default = $this->fallback($groupId, $storeId);
        $hidden = [];
        foreach (array_keys($this->paths()) as $categoryId) {
            if (!$this->resolver->category($entries[$categoryId] ?? null, $default)->canView()) {
                $hidden[] = $categoryId;
            }
        }

        return $hidden;
    }

    /**
     * Whether the product may be shown.
     *
     * @param int $productId
     * @return bool
     */
    public function canView(int $productId): bool
    {
        if (!$this->isActive()) {
            return true;
        }

        return $this->product($productId)->canView();
    }

    /**
     * Whether its price may be shown.
     *
     * @param int $productId
     * @return bool
     */
    public function canSeePrice(int $productId): bool
    {
        if (!$this->config->isEnabled()) {
            return true;
        }

        return $this->product($productId)->canSeePrice();
    }

    /**
     * Whether the product may be bought on the current page.
     *
     * @param int $productId
     * @return bool
     */
    public function isBuyable(int $productId): bool
    {
        if (!$this->isActive()) {
            return true;
        }

        return $this->product($productId)->canBuy();
    }

    /**
     * Whether a group may buy the product in a store.
     *
     * @param int $productId
     * @param int $groupId
     * @param int $storeId
     * @return bool
     */
    public function canBuy(int $productId, int $groupId, int $storeId): bool
    {
        if (!$this->config->isEnabled($storeId)) {
            return true;
        }

        return $this->ofProduct($productId, $groupId, $storeId)->canBuy();
    }

    /**
     * Whether the price filter of the layered navigation may be offered.
     *
     * @return bool
     */
    public function canFilterByPrice(): bool
    {
        if (!$this->isActive()) {
            return true;
        }

        $category = $this->registry->registry('current_category');
        if ($category) {
            return $this->category((int) $category->getId())->canSeePrice();
        }

        return $this->fallback($this->groups->get(), $this->storeId(null))->canSeePrice();
    }

    /**
     * Removes what the visitor may not see from a product collection.
     *
     * @param Collection $collection
     * @param bool $mustBeBuyable Product links only offer what can be bought.
     * @return void
     */
    public function filter(Collection $collection, bool $mustBeBuyable = false): void
    {
        if (!$this->isActive()) {
            return;
        }

        $storeId = $this->storeId((int) $collection->getStoreId() ?: null);
        [$open, $ruled, $default] = $this->lists($this->groups->get(), $storeId, $mustBeBuyable);
        if ($default) {
            if (count($open) === count($ruled)) {
                return;
            }
        }

        $this->permissions->restrict($collection->getSelect(), $storeId, $open, $ruled, $default);
    }

    /**
     * The products the visitor may not see, for the search query.
     *
     * @return int[]
     */
    public function hiddenProductIds(): array
    {
        if (!$this->isActive()) {
            return [];
        }

        $groupId = $this->groups->get();
        $storeId = $this->storeId(null);
        $key = 'hidden-' . $storeId . '-' . $groupId;
        if (!isset($this->known[$key])) {
            [$open, $ruled, $default] = $this->lists($groupId, $storeId, false);
            $this->known[$key] = $default && count($open) === count($ruled)
                ? []
                : $this->permissions->hiddenProducts($storeId, $open, $ruled, $default);
        }

        return $this->known[$key];
    }

    /**
     * What may be done with a product on the current page: the category being browsed decides for its own products.
     *
     * @param int $productId
     * @return Access
     */
    private function product(int $productId): Access
    {
        $groupId = $this->groups->get();
        $storeId = $this->storeId(null);
        $current = $this->registry->registry('current_category');
        $currentId = $current ? (int) $current->getId() : 0;
        $entry = $this->entries($groupId, $storeId)[$currentId] ?? null;
        if ($entry !== null) {
            if (in_array($currentId, $this->categoriesOf($productId, $storeId), true)) {
                return $this->resolver->category($entry, $this->fallback($groupId, $storeId));
            }
        }

        return $this->ofProduct($productId, $groupId, $storeId);
    }

    /**
     * What may be done with a product, whatever page it is on.
     *
     * @param int $productId
     * @param int $groupId
     * @param int $storeId
     * @return Access
     */
    private function ofProduct(int $productId, int $groupId, int $storeId): Access
    {
        $ids = array_flip($this->categoriesOf($productId, $storeId));

        return $this->resolver->product(
            array_intersect_key($this->entries($groupId, $storeId), $ids),
            $this->fallback($groupId, $storeId)
        );
    }

    /**
     * Open categories, categories with a rule, and whether a product without any rule is shown.
     *
     * @param int $groupId
     * @param int $storeId
     * @param bool $mustBeBuyable
     * @return array{0: int[], 1: int[], 2: bool}
     */
    private function lists(int $groupId, int $storeId, bool $mustBeBuyable): array
    {
        $default = $this->fallback($groupId, $storeId);
        $entries = $this->entries($groupId, $storeId);
        $open = [];
        foreach ($entries as $categoryId => $entry) {
            $access = $this->resolver->category($entry, $default);
            if ($mustBeBuyable ? $access->canView() && $access->canBuy() : $access->canView()) {
                $open[] = $categoryId;
            }
        }

        $unruled = $this->resolver->category(null, $default);

        return [$open, array_keys($entries), $mustBeBuyable ? $unruled->canBuy() : $unruled->canView()];
    }

    /**
     * The rules of the categories for a group on a store's website.
     *
     * @param int $groupId
     * @param int $storeId
     * @return array<int, array<string, int>>
     */
    private function entries(int $groupId, int $storeId): array
    {
        $websiteId = (int) $this->storeManager->getStore($storeId)->getWebsiteId();
        $key = 'entries-' . $websiteId . '-' . $groupId;
        if (!isset($this->known[$key])) {
            $this->known[$key] = $this->resolver->index(
                $this->paths(),
                $this->permissions->rows($websiteId, $groupId)
            );
        }

        return $this->known[$key];
    }

    /**
     * The category tree.
     *
     * @return array<int, int[]>
     */
    private function paths(): array
    {
        if (!isset($this->known['paths'])) {
            $this->known['paths'] = $this->permissions->paths();
        }

        return $this->known['paths'];
    }

    /**
     * The categories of a product.
     *
     * @param int $productId
     * @param int $storeId
     * @return int[]
     */
    private function categoriesOf(int $productId, int $storeId): array
    {
        $key = 'product-' . $productId . '-' . $storeId;
        if (!isset($this->known[$key])) {
            $this->known[$key] = $this->permissions->categoriesOf($productId, $storeId);
        }

        return $this->known[$key];
    }

    /**
     * A store, the current one when none is named.
     *
     * @param int|null $storeId
     * @return int
     */
    private function storeId(?int $storeId): int
    {
        return $storeId ?: (int) $this->storeManager->getStore()->getId();
    }

    /**
     * What the store settings allow a group.
     *
     * @param int $groupId
     * @param int $storeId
     * @return Access
     */
    private function fallback(int $groupId, int $storeId): Access
    {
        $view = $this->config->isGranted('grant_catalog_category_view', $groupId, $storeId);
        $price = $this->config->isGranted('grant_catalog_product_price', $groupId, $storeId);
        $checkout = $this->config->isGranted('grant_checkout_items', $groupId, $storeId);

        return new Access($view, $price, $checkout);
    }
}
