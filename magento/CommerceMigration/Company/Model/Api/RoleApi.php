<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\Api;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Api\Data\PermissionInterfaceFactory;
use CommerceMigration\Company\Api\Data\RoleInterface;
use CommerceMigration\Company\Api\Data\RoleInterfaceFactory;
use CommerceMigration\Company\Api\Data\RoleSearchResultsInterfaceFactory;
use CommerceMigration\Company\Api\RoleApiInterface;
use CommerceMigration\Company\Exception\MembershipException;
use CommerceMigration\Company\Model\ResourceModel\Account;
use CommerceMigration\Company\Model\ResourceModel\Lists;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Model\ResourcePool;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Company roles for outside systems.
 */
class RoleApi implements RoleApiInterface
{
    /** @var Account */
    private Account $accounts;

    /** @var Member */
    private Member $members;

    /** @var ResourcePool */
    private ResourcePool $resources;

    /** @var CompanyRepositoryInterface */
    private CompanyRepositoryInterface $companies;

    /** @var CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /** @var Lists */
    private Lists $lists;

    /** @var RoleInterfaceFactory */
    private RoleInterfaceFactory $roleFactory;

    /** @var PermissionInterfaceFactory */
    private PermissionInterfaceFactory $permissionFactory;

    /** @var RoleSearchResultsInterfaceFactory */
    private RoleSearchResultsInterfaceFactory $resultsFactory;

    /**
     * Constructor.
     *
     * @param Account $accounts
     * @param Member $members
     * @param ResourcePool $resources
     * @param CompanyRepositoryInterface $companies
     * @param CustomerRepositoryInterface $customers
     * @param Lists $lists
     * @param RoleInterfaceFactory $roleFactory
     * @param PermissionInterfaceFactory $permissionFactory
     * @param RoleSearchResultsInterfaceFactory $resultsFactory
     */
    public function __construct(
        Account $accounts,
        Member $members,
        ResourcePool $resources,
        CompanyRepositoryInterface $companies,
        CustomerRepositoryInterface $customers,
        Lists $lists,
        RoleInterfaceFactory $roleFactory,
        PermissionInterfaceFactory $permissionFactory,
        RoleSearchResultsInterfaceFactory $resultsFactory
    ) {
        $this->accounts = $accounts;
        $this->members = $members;
        $this->resources = $resources;
        $this->companies = $companies;
        $this->customers = $customers;
        $this->lists = $lists;
        $this->roleFactory = $roleFactory;
        $this->permissionFactory = $permissionFactory;
        $this->resultsFactory = $resultsFactory;
    }

    /**
     * @inheritdoc
     */
    public function get($roleId)
    {
        return $this->role($this->row((int) $roleId));
    }

    /**
     * @inheritdoc
     */
    public function getList(SearchCriteriaInterface $searchCriteria)
    {
        [$rows, $total] = $this->lists->find('company_roles', $searchCriteria);
        $results = $this->resultsFactory->create();
        $results->setSearchCriteria($searchCriteria);
        $results->setTotalCount($total);
        $results->setItems(array_map([$this, 'role'], $rows));

        return $results;
    }

    /**
     * @inheritdoc
     */
    public function save(RoleInterface $role, $id = 0)
    {
        $roleId = (int) $id ?: (int) $role->getId();
        $row = $roleId === 0 ? [] : $this->row($roleId);
        $companyId = (int) ($row['company_id'] ?? $role->getCompanyId());
        $this->companies->get($companyId);
        $name = trim((string) ($role->getRoleName() ?? $row['role_name'] ?? ''));
        if ($name === '') {
            throw new MembershipException(__('Enter a name for the role.'));
        }

        $allowed = $roleId === 0 ? [] : $this->accounts->allowed($roleId);
        if ($role->getPermissions() !== null) {
            $allowed = [];
            foreach ($role->getPermissions() as $permission) {
                if ($permission->getPermission() === 'allow') {
                    $allowed[] = $permission->getResourceId();
                }
            }
        }

        $answers = [];
        foreach ($this->resources->all() as $resourceId) {
            $answers[$resourceId] = in_array($resourceId, $allowed, true);
        }

        return $this->get($this->accounts->saveRole($companyId, $roleId, $name, $answers));
    }

    /**
     * @inheritdoc
     */
    public function delete($roleId)
    {
        $this->row((int) $roleId);
        if ($this->accounts->isRoleUsed((int) $roleId)) {
            throw new MembershipException(__('Give the users of this role another one first.'));
        }

        $this->accounts->deleteRole((int) $roleId);

        return true;
    }

    /**
     * @inheritdoc
     */
    public function assignRoles($userId, array $roles)
    {
        $member = $this->members->find((int) $userId);
        if ($member === null) {
            throw new MembershipException(__('Name one role for a user of a company.'));
        }

        if (count($roles) !== 1) {
            throw new MembershipException(__('Name one role for a user of a company.'));
        }

        $roleId = (int) reset($roles)->getId();
        if ((int) $this->row($roleId)['company_id'] !== (int) $member['company_id']) {
            throw new MembershipException(__('The role does not belong to your company.'));
        }

        $this->accounts->setUserRole((int) $userId, $roleId);

        return true;
    }

    /**
     * @inheritdoc
     */
    public function getRoleUsers($roleId)
    {
        $this->row((int) $roleId);
        $users = [];
        foreach ($this->accounts->roleUserIds((int) $roleId) as $userId) {
            $users[] = $this->customers->getById($userId);
        }

        return $users;
    }

    /**
     * Role the role api.
     *
     * @param array<string,mixed> $row
     * @return RoleInterface
     */
    public function role(array $row): RoleInterface
    {
        $allowed = $this->accounts->allowed((int) $row['role_id']);
        $permissions = [];
        foreach ($this->resources->all() as $resourceId) {
            $permission = $this->permissionFactory->create();
            $permission->setRoleId((int) $row['role_id']);
            $permission->setResourceId($resourceId);
            $permission->setPermission(in_array($resourceId, $allowed, true) ? 'allow' : 'deny');
            $permissions[] = $permission;
        }

        $role = $this->roleFactory->create();
        $role->setId((int) $row['role_id']);
        $role->setRoleName((string) $row['role_name']);
        $role->setCompanyId((int) $row['company_id']);
        $role->setPermissions($permissions);

        return $role;
    }

    /**
     * Row the role api.
     *
     * @param int $roleId
     * @return array<string, mixed>
     */
    private function row(int $roleId): array
    {
        $row = $this->accounts->role($roleId);
        if ($row === null) {
            throw NoSuchEntityException::singleField('roleId', $roleId);
        }

        return $row;
    }
}
