<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use CommerceMigration\Company\Model\Config;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Api\PermissionCheckerInterface;

/**
 * Company rights over orders: their own need "view orders", a subordinate's needs "view orders of subordinate
 * users", another member's needs "view all orders".
 */
class OrderVisibility
{
    /** @var Config */
    private Config $config;

    /** @var Member */
    private Member $members;

    /** @var PermissionCheckerInterface */
    private PermissionCheckerInterface $permissions;

    /** @var SubtreeService */
    private SubtreeService $subtree;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param Member $members
     * @param PermissionCheckerInterface $permissions
     * @param SubtreeService $subtree
     */
    public function __construct(
        Config $config,
        Member $members,
        PermissionCheckerInterface $permissions,
        SubtreeService $subtree
    ) {
        $this->config = $config;
        $this->members = $members;
        $this->permissions = $permissions;
        $this->subtree = $subtree;
    }

    /**
     * Whether company rules apply to this customer at all.
     *
     * @param int $customerId
     * @return bool
     */
    public function isCompanyUser(int $customerId): bool
    {
        if ($customerId === 0) {
            return false;
        }

        if (!$this->config->isActive()) {
            return false;
        }

        $member = $this->members->find($customerId);

        return $member !== null && (int) $member['company_id'] !== 0;
    }

    /**
     * Tells whether it can view own.
     *
     * @param int $customerId
     * @return bool
     */
    public function canViewOwn(int $customerId): bool
    {
        return !$this->isCompanyUser($customerId) || $this->allows($customerId, 'view_orders');
    }

    /**
     * Tells whether it can view others.
     *
     * @param int $customerId
     * @param int $ownerId Who placed the order.
     * @return bool
     */
    public function canViewOthers(int $customerId, int $ownerId): bool
    {
        if ($ownerId === 0) {
            return false;
        }

        if (!$this->isCompanyUser($customerId)) {
            return false;
        }

        if (!$this->isCompanyUser($ownerId)) {
            return false;
        }

        $viewer = $this->members->find($customerId);
        $owner = $this->members->find($ownerId);
        if ((int) $viewer['company_id'] !== (int) $owner['company_id']) {
            return false;
        }

        if ($this->allows($customerId, 'view_all_orders')) {
            return true;
        }

        return $this->allows($customerId, 'view_orders_sub')
            && in_array($ownerId, $this->subtree->userIds($customerId), true);
    }

    /**
     * Allows the order visibility.
     *
     * @param int $customerId
     * @param string $right
     * @return bool
     */
    private function allows(int $customerId, string $right): bool
    {
        return $this->permissions->isAllowed($customerId, 'Magento_Sales::' . $right);
    }
}
