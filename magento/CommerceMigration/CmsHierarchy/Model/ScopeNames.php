<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Model;

use Magento\Store\Model\StoreManagerInterface;

/**
 * The places a tree can belong to, and what to call them.
 */
class ScopeNames
{
    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /**
     * Constructor.
     *
     * @param StoreManagerInterface $stores
     */
    public function __construct(StoreManagerInterface $stores)
    {
        $this->stores = $stores;
    }

    /**
     * The name of one place.
     *
     * @param string $scope
     * @param int $scopeId
     * @return string
     */
    public function name(string $scope, int $scopeId): string
    {
        return $this->options()[$scope . ':' . $scopeId] ?? $scope . ' ' . $scopeId;
    }

    /**
     * Every place, keyed as "type:id".
     *
     * @return array<string, string>
     */
    public function options(): array
    {
        $options = [Config::SCOPE_DEFAULT . ':0' => (string) __('All Store Views')];
        foreach ($this->stores->getWebsites() as $website) {
            $options[Config::SCOPE_WEBSITE . ':' . $website->getId()] = (string) $website->getName();
            foreach ($website->getStores() as $store) {
                $key = Config::SCOPE_STORE . ':' . $store->getId();
                $options[$key] = $website->getName() . ' / ' . $store->getName();
            }
        }

        return $options;
    }
}
