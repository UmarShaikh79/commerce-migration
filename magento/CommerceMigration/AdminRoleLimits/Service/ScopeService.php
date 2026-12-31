<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\Service;

use CommerceMigration\AdminRoleLimits\Data\Scope;
use CommerceMigration\AdminRoleLimits\Model\ResourceModel\Role;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Reads an admin user's limit and turns it into websites and store views.
 */
class ScopeService
{
    /** @var \CommerceMigration\AdminRoleLimits\Model\ResourceModel\Role */
    private Role $roles;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param Role $roles
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        Role $roles,
        StoreManagerInterface $storeManager
    ) {
        $this->roles = $roles;
        $this->storeManager = $storeManager;
    }

    /**
     * A user without a role row is treated as limited to nothing.
     *
     * @param int $userId
     * @return Scope
     */
    public function forUser(int $userId): Scope
    {
        $role = $this->roles->ofUser($userId);
        if ($role === []) {
            return new Scope(true);
        }

        if ((int) $role['gws_is_all'] === 1) {
            return new Scope();
        }

        $websiteIds = $this->numbers((string) $role['gws_websites']);
        $groupIds = $this->numbers((string) $role['gws_store_groups']);
        $storeIds = [];
        $seen = $websiteIds;
        foreach ($this->storeManager->getStores() as $store) {
            $inWebsite = in_array((int) $store->getWebsiteId(), $websiteIds, true);
            $inGroup = in_array((int) $store->getStoreGroupId(), $groupIds, true);
            if (!$inWebsite) {
                if (!$inGroup) {
                    continue;
                }
            }

            $storeIds[] = (int) $store->getId();
            $seen[] = (int) $store->getWebsiteId();
        }

        return new Scope(true, array_values(array_unique($seen)), $storeIds);
    }

    /**
     * Ids from a comma separated list.
     *
     * @param string $list
     * @return int[]
     */
    private function numbers(string $list): array
    {
        return array_values(array_filter(array_map('intval', explode(',', $list))));
    }
}
