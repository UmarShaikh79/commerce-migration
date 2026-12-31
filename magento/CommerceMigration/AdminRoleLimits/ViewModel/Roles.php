<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\ViewModel;

use CommerceMigration\AdminRoleLimits\Model\ResourceModel\Role;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Roles and websites for the admin screen.
 */
class Roles implements ArgumentInterface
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
     * The admin roles.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRoles(): array
    {
        return $this->roles->all();
    }

    /**
     * Website id to name.
     *
     * @return array<int, string>
     */
    public function getWebsites(): array
    {
        $names = [];
        foreach ($this->storeManager->getWebsites() as $website) {
            $names[(int) $website->getId()] = (string) $website->getName();
        }

        return $names;
    }
}
