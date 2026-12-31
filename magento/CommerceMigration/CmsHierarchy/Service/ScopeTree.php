<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Service;

use CommerceMigration\CmsHierarchy\Data\Node;
use CommerceMigration\CmsHierarchy\Data\Scope;
use CommerceMigration\CmsHierarchy\Model\Config;
use CommerceMigration\CmsHierarchy\Model\ResourceModel\Nodes;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Which tree a place uses: its own, else its website's, else the one used everywhere.
 */
class ScopeTree
{
    /** @var Nodes */
    private Nodes $nodes;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /** @var array<int, array<int, Node>> */
    private array $trees = [];

    /**
     * Constructor.
     *
     * @param Nodes $nodes
     * @param StoreManagerInterface $stores
     */
    public function __construct(Nodes $nodes, StoreManagerInterface $stores)
    {
        $this->nodes = $nodes;
        $this->stores = $stores;
    }

    /**
     * The place whose tree applies to the given one.
     *
     * @param Scope $scope
     * @return Scope
     */
    public function effective(Scope $scope): Scope
    {
        if ($scope->isDefault()) {
            return $scope;
        }

        if ($this->nodes->hasOwnTree($scope)) {
            return $scope;
        }

        if ($scope->type === Config::SCOPE_WEBSITE) {
            return new Scope();
        }

        $websiteId = (int) $this->stores->getStore($scope->id)->getWebsiteId();

        return $this->effective(new Scope(Config::SCOPE_WEBSITE, $websiteId));
    }

    /**
     * The tree a store view shows.
     *
     * @param int $storeId
     * @return array<int, Node>
     */
    public function forStore(int $storeId): array
    {
        if (!isset($this->trees[$storeId])) {
            $this->trees[$storeId] = $this->nodes->tree($this->effective(new Scope(Config::SCOPE_STORE, $storeId)));
        }

        return $this->trees[$storeId];
    }
}
