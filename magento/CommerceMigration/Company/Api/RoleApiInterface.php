<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Api;

/**
 * The Commerce company role API.
 */
interface RoleApiInterface
{
    /**
     * One role.
     *
     * @param int $roleId
     * @return \CommerceMigration\Company\Api\Data\RoleInterface
     */
    public function get(int $roleId);

    /**
     * Roles matching the criteria.
     *
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \CommerceMigration\Company\Api\Data\RoleSearchResultsInterface
     */
    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria);

    /**
     * Creates a role, or changes one.
     *
     * @param \CommerceMigration\Company\Api\Data\RoleInterface $role
     * @param int $id
     * @return \CommerceMigration\Company\Api\Data\RoleInterface
     */
    public function save(\CommerceMigration\Company\Api\Data\RoleInterface $role, int $id = 0);

    /**
     * Removes a role nobody has.
     *
     * @param int $roleId
     * @return bool
     */
    public function delete(int $roleId);

    /**
     * Gives a company user a role.
     *
     * @param int $userId
     * @param \CommerceMigration\Company\Api\Data\RoleInterface[] $roles
     * @return bool
     */
    public function assignRoles(int $userId, array $roles);

    /**
     * The users of a role.
     *
     * @param int $roleId
     * @return \Magento\Customer\Api\Data\CustomerInterface[]
     */
    public function getRoleUsers(int $roleId);
}
