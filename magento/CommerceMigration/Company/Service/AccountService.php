<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Api\PermissionCheckerInterface;
use CommerceMigration\Company\Exception\MembershipException;
use CommerceMigration\Company\Model\ResourceModel\Account;
use CommerceMigration\Company\Model\ResourceModel\CustomerAccount;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Model\ResourcePool;

/**
 * What a company user does with the company itself and its roles. Every action checks the user's own right first.
 */
class AccountService
{
    private const INFORMATION = ['company_name', 'legal_name', 'company_email', 'vat_tax_id', 'reseller_id'];

    private const ADDRESS = [
        'street', 'city', 'country_id', 'region', 'region_id', 'postcode', 'telephone',
    ];

    /** @var Member */
    private Member $members;

    /** @var PermissionCheckerInterface */
    private PermissionCheckerInterface $permissions;

    /** @var CompanyRepositoryInterface */
    private CompanyRepositoryInterface $companies;

    /** @var Account */
    private Account $accounts;

    /** @var ResourcePool */
    private ResourcePool $resources;

    /** @var CustomerAccount */
    private CustomerAccount $customerAccounts;

    /** @var RegionService */
    private RegionService $regions;

    /**
     * Constructor.
     *
     * @param Member $members
     * @param PermissionCheckerInterface $permissions
     * @param CompanyRepositoryInterface $companies
     * @param Account $accounts
     * @param ResourcePool $resources
     * @param CustomerAccount $customerAccounts
     * @param RegionService $regions
     */
    public function __construct(
        Member $members,
        PermissionCheckerInterface $permissions,
        CompanyRepositoryInterface $companies,
        Account $accounts,
        ResourcePool $resources,
        CustomerAccount $customerAccounts,
        RegionService $regions
    ) {
        $this->members = $members;
        $this->permissions = $permissions;
        $this->companies = $companies;
        $this->accounts = $accounts;
        $this->resources = $resources;
        $this->customerAccounts = $customerAccounts;
        $this->regions = $regions;
    }

    /**
     * The user's company, when the user has the right.
     *
     * @param int $customerId
     * @param string $resource For example users_edit.
     * @return int
     * @throws MembershipException
     */
    public function require(int $customerId, string $resource): int
    {
        $member = $this->members->find($customerId);
        if ($member === null) {
            throw new MembershipException(__('You are not allowed to do this.'));
        }

        if (!$this->can($customerId, $resource)) {
            throw new MembershipException(__('You are not allowed to do this.'));
        }

        return (int) $member['company_id'];
    }

    /**
     * Can the account service.
     *
     * @param int $customerId
     * @param string $resource
     * @return bool
     */
    public function can(int $customerId, string $resource): bool
    {
        return $this->permissions->isAllowed($customerId, 'Magento_Company::' . $resource);
    }

    /**
     * Saves the parts of the profile the user may change; the rest is left as it is.
     *
     * @param int $customerId
     * @param array $values
     * @return void
     */
    public function saveProfile(int $customerId, array $values): void
    {
        $fields = array_merge(
            $this->can($customerId, 'edit_account') ? self::INFORMATION : [],
            $this->can($customerId, 'edit_address') ? self::ADDRESS : []
        );
        $member = $this->members->find($customerId);
        if ($member === null) {
            throw new MembershipException(__('You are not allowed to do this.'));
        }

        if ($fields === []) {
            throw new MembershipException(__('You are not allowed to do this.'));
        }

        $company = $this->companies->get((int) $member['company_id']);
        $movesRegion = isset($values['country_id']) ?: isset($values['region_id']);
        if ($movesRegion) {
            $values['country_id'] = (string) ($values['country_id'] ?? $company->getData('country_id'));
            $values = $this->regions->apply($values);
        }

        foreach ($fields as $field) {
            if (!isset($values[$field])) {
                continue;
            }

            if (!is_scalar($values[$field])) {
                continue;
            }

            $company->setData($field, trim((string) $values[$field]));
        }

        $this->companies->save($company);
    }

    /**
     * Save role.
     *
     * @param int $customerId
     * @param int $roleId 0 for a new role.
     * @param string $name
     * @param string[] $allowed
     * @return int
     */
    public function saveRole(int $customerId, int $roleId, string $name, array $allowed): int
    {
        $companyId = $this->require($customerId, 'roles_edit');
        $name = trim($name);
        if ($name === '') {
            throw new MembershipException(__('Enter a role name of up to 40 characters.'));
        }

        if (mb_strlen($name) > 40) {
            throw new MembershipException(__('Enter a role name of up to 40 characters.'));
        }

        if ($roleId !== 0) {
            $this->assertRole($companyId, $roleId);
        }

        foreach ($this->accounts->roles($companyId) as $role) {
            if ((int) $role['role_id'] === $roleId) {
                continue;
            }

            if (strcasecmp((string) $role['role_name'], $name) !== 0) {
                continue;
            }

            throw new MembershipException(__('A role with this name already exists.'));
        }

        $answers = [];
        foreach ($this->resources->all() as $resourceId) {
            $answers[$resourceId] = in_array($resourceId, $allowed, true);
        }

        return $this->accounts->saveRole($companyId, $roleId, $name, $answers);
    }

    /**
     * Delete role.
     *
     * @param int $customerId
     * @param int $roleId
     * @return void
     */
    public function deleteRole(int $customerId, int $roleId): void
    {
        $companyId = $this->require($customerId, 'roles_edit');
        $this->assertRole($companyId, $roleId);
        if ($this->accounts->isRoleUsed($roleId)) {
            throw new MembershipException(__('Give the users of this role another one first.'));
        }

        $this->accounts->deleteRole($roleId);
    }

    /**
     * Assert role.
     *
     * @param int $companyId
     * @param int $roleId 0 means no role.
     * @return void
     * @throws MembershipException
     */
    public function assertRole(int $companyId, int $roleId): void
    {
        $own = array_map('intval', array_column($this->accounts->roles($companyId), 'role_id'));
        if ($roleId === 0) {
            return;
        }

        if (in_array($roleId, $own, true)) {
            return;
        }

        throw new MembershipException(__('The role does not belong to your company.'));
    }

    /**
     * Find customer.
     *
     * @param string $email
     * @param int $websiteId
     * @return int 0 when there is no such customer.
     */
    public function findCustomer(string $email, int $websiteId): int
    {
        return $this->customerAccounts->findId($email, $websiteId);
    }
}
