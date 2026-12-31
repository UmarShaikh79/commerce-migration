<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\ViewModel;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Api\Data\CompanyInterface;
use CommerceMigration\Company\Exception\MembershipException;
use CommerceMigration\Company\Model\ResourceModel\Account;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Model\ResourcePool;
use CommerceMigration\Company\Model\Source\Permissions;
use CommerceMigration\Company\Service\AccountService;
use CommerceMigration\Company\Service\Invitation;
use CommerceMigration\Company\Service\SubtreeService;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\User\Model\UserFactory;

/**
 * What the company account pages show to the signed in customer.
 */
class CompanyPages implements ArgumentInterface
{
    /** @var Session */
    private Session $session;

    /** @var Member */
    private Member $members;

    /** @var CompanyRepositoryInterface */
    private CompanyRepositoryInterface $companies;

    /** @var Account */
    private Account $accounts;

    /** @var ResourcePool */
    private ResourcePool $resources;

    /** @var Permissions */
    private Permissions $permissions;

    /** @var AccountService */
    private AccountService $service;

    /** @var SubtreeService */
    private SubtreeService $subtree;

    /** @var Invitation */
    private Invitation $invitation;

    /** @var CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /** @var UserFactory */
    private UserFactory $users;

    /**
     * Constructor.
     *
     * @param Session $session
     * @param Member $members
     * @param CompanyRepositoryInterface $companies
     * @param Account $accounts
     * @param ResourcePool $resources
     * @param Permissions $permissions
     * @param AccountService $service
     * @param SubtreeService $subtree
     * @param Invitation $invitation
     * @param CustomerRepositoryInterface $customers
     * @param UserFactory $users
     */
    public function __construct(
        Session $session,
        Member $members,
        CompanyRepositoryInterface $companies,
        Account $accounts,
        ResourcePool $resources,
        Permissions $permissions,
        AccountService $service,
        SubtreeService $subtree,
        Invitation $invitation,
        CustomerRepositoryInterface $customers,
        UserFactory $users
    ) {
        $this->session = $session;
        $this->members = $members;
        $this->companies = $companies;
        $this->accounts = $accounts;
        $this->resources = $resources;
        $this->permissions = $permissions;
        $this->service = $service;
        $this->subtree = $subtree;
        $this->invitation = $invitation;
        $this->customers = $customers;
        $this->users = $users;
    }

    /**
     * Can the company pages.
     *
     * @param string $resource For example users_view.
     * @return bool
     */
    public function can(string $resource): bool
    {
        return $this->service->can($this->customerId(), $resource);
    }

    /**
     * Customer id.
     *
     * @return int
     */
    public function customerId(): int
    {
        return (int) $this->session->getCustomerId();
    }

    /**
     * Get company.
     *
     * @return CompanyInterface|null
     */
    public function getCompany()
    {
        $id = $this->companyId();

        return $id === 0 ? null : $this->companies->get($id);
    }

    /**
     * Get users.
     *
     * @param int $page
     * @return array<int, array<string, mixed>> The users at and below the signed in one.
     */
    public function getUsers(int $page = 1): array
    {
        if (!$this->can('users_view')) {
            return [];
        }

        return $this->accounts->users($this->companyId(), $this->subtree->userIds($this->customerId()), max(1, $page));
    }

    /**
     * Get user pages.
     *
     * @return int
     */
    public function getUserPages(): int
    {
        return $this->can('users_view') ? (int) ceil(count($this->subtree->userIds($this->customerId())) / 50) : 0;
    }

    /**
     * Get roles.
     *
     * @return array<int, array<string, mixed>> Each with the resources it allows.
     */
    public function getRoles(): array
    {
        $roles = $this->accounts->roles($this->companyId());
        foreach ($roles as &$role) {
            $role['allowed'] = $this->accounts->allowed((int) $role['role_id']);
        }

        return $roles;
    }

    /**
     * Get permission rows.
     *
     * @return array<string, array{0: string, 1: int}>
     */
    public function getPermissionRows(): array
    {
        return $this->permissions->rows($this->resources->all());
    }

    /**
     * Get tree.
     *
     * @return array<int, array<string, mixed>> The signed in user's part of the tree, with names and depth.
     */
    public function getTree(): array
    {
        if (!$this->can('users_view')) {
            return [];
        }

        $names = [];
        foreach ($this->accounts->tree($this->companyId()) as $row) {
            $names[(int) $row['structure_id']] = $row;
        }

        $nodes = [];
        foreach ($this->subtree->nodes($this->customerId()) as $node) {
            $node += $names[(int) $node['structure_id']] ?? [];
            $isTeam = (int) $node['entity_type'] === 1;
            $node['label'] = $isTeam
                ? (string) ($node['name'] ?? '')
                : trim(($node['firstname'] ?? '') . ' ' . ($node['lastname'] ?? ''));
            $node['depth'] = substr_count((string) $node['path'], '/');
            $node['description'] = $isTeam ? (string) ($node['description'] ?? '') : '';
            $nodes[] = $node;
        }

        $base = $nodes === [] ? 0 : min(array_column($nodes, 'depth'));
        foreach ($nodes as &$node) {
            $node['depth'] -= $base;
        }

        return $nodes;
    }

    /**
     * Get contacts.
     *
     * @return array<string, string> Who to talk to: heading => name and email.
     */
    public function getContacts(): array
    {
        $company = $this->getCompany();
        if ($company === null) {
            return [];
        }

        $contacts = [];
        try {
            $administrator = $this->customers->getById((int) $company->getAdministratorId());
            $contacts['Company Administrator'] = trim(
                $administrator->getFirstname() . ' ' . $administrator->getLastname()
            ) . ', ' . $administrator->getEmail();
        } catch (NoSuchEntityException $exception) {
            $contacts = [];
        }

        $representative = $this->users->create()->load((int) $company->getSalesRepresentativeId());
        if ($representative->getId()) {
            $contacts['Sales Representative'] = trim(
                $representative->getFirstName() . ' ' . $representative->getLastName()
            ) . ', ' . $representative->getEmail();
        }

        return $contacts;
    }

    /**
     * Get methods.
     *
     * @param string $kind payment or shipping
     * @return string[] The methods chosen for the company; empty when the store's settings apply.
     */
    public function getMethods(string $kind): array
    {
        $row = $this->accounts->methods($kind, $this->companyId());
        if (!empty($row['use_config_settings'])) {
            return [];
        }

        if ((int) ($row['applicable_' . $kind . '_method'] ?? 0) !== 2) {
            return [];
        }

        return array_filter(explode(',', (string) ($row['available_' . $kind . '_methods'] ?? '')));
    }

    /**
     * Get membership.
     *
     * @return array<string, string>|null The signed in user's company, job title and role.
     */
    public function getMembership(): ?array
    {
        $member = $this->members->find($this->customerId());
        if ($member === null) {
            return null;
        }

        if ((int) $member['company_id'] === 0) {
            return null;
        }

        $company = $this->companies->get((int) $member['company_id']);
        $role = (int) $company->getAdministratorId() === $this->customerId() ? 'Company Administrator' : '';
        foreach ($this->accounts->users((int) $member['company_id'], [$this->customerId()]) as $user) {
            foreach ($this->accounts->roles((int) $member['company_id']) as $own) {
                if ($role !== '') {
                    continue;
                }

                if ((int) $own['role_id'] !== (int) $user['role_id']) {
                    continue;
                }

                $role = (string) $own['role_name'];
            }
        }

        return [
            'company' => (string) $company->getCompanyName(),
            'job_title' => (string) ($member['job_title'] ?? ''),
            'role' => $role,
        ];
    }

    /**
     * Get inviting company.
     *
     * @param string $code
     * @return string The inviting company, empty when the code is not good for the signed in customer.
     */
    public function getInvitingCompany(string $code): string
    {
        try {
            $values = $this->invitation->read($code);
        } catch (MembershipException $exception) {
            return '';
        }

        if ((int) ($values['customer'] ?? 0) !== $this->customerId()) {
            return '';
        }

        return (string) $this->companies->get((int) $values['company'])->getCompanyName();
    }

    /**
     * Company id.
     *
     * @return int
     */
    private function companyId(): int
    {
        $member = $this->members->find($this->customerId());

        return (int) ($member['company_id'] ?? 0);
    }
}
