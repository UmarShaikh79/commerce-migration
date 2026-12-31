<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Data\UserInput;
use CommerceMigration\Company\Exception\MembershipException;
use CommerceMigration\Company\Model\ResourceModel\Account;
use CommerceMigration\Company\Model\ResourceModel\Member;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;

/**
 * What a company user with the right to manage users does with other users.
 */
class UserService
{
    /** @var AccountService */
    private AccountService $accounts;

    /** @var SubtreeService */
    private SubtreeService $subtree;

    /** @var MemberService */
    private MemberService $memberService;

    /** @var StructureService */
    private StructureService $structureService;

    /** @var Member */
    private Member $members;

    /** @var Account */
    private Account $account;

    /** @var CompanyRepositoryInterface */
    private CompanyRepositoryInterface $companies;

    /** @var CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /** @var CustomerInterfaceFactory */
    private CustomerInterfaceFactory $customerFactory;

    /** @var AccountManagementInterface */
    private AccountManagementInterface $accountManagement;

    /** @var Invitation */
    private Invitation $invitation;

    /** @var Mailer */
    private Mailer $mailer;

    /**
     * Constructor.
     *
     * @param AccountService $accounts
     * @param SubtreeService $subtree
     * @param MemberService $memberService
     * @param StructureService $structureService
     * @param Member $members
     * @param Account $account
     * @param CompanyRepositoryInterface $companies
     * @param CustomerRepositoryInterface $customers
     * @param CustomerInterfaceFactory $customerFactory
     * @param AccountManagementInterface $accountManagement
     * @param Invitation $invitation
     * @param Mailer $mailer
     */
    public function __construct(
        AccountService $accounts,
        SubtreeService $subtree,
        MemberService $memberService,
        StructureService $structureService,
        Member $members,
        Account $account,
        CompanyRepositoryInterface $companies,
        CustomerRepositoryInterface $customers,
        CustomerInterfaceFactory $customerFactory,
        AccountManagementInterface $accountManagement,
        Invitation $invitation,
        Mailer $mailer
    ) {
        $this->accounts = $accounts;
        $this->subtree = $subtree;
        $this->memberService = $memberService;
        $this->structureService = $structureService;
        $this->members = $members;
        $this->account = $account;
        $this->companies = $companies;
        $this->customers = $customers;
        $this->customerFactory = $customerFactory;
        $this->accountManagement = $accountManagement;
        $this->invitation = $invitation;
        $this->mailer = $mailer;
    }

    /**
     * Creates a new user, or invites a customer who already has an account.
     *
     * @param int $actorId
     * @param UserInput $input
     * @param int $websiteId
     * @return string What happened, for the person who asked.
     * @throws MembershipException
     */
    public function add(int $actorId, UserInput $input, int $websiteId): string
    {
        $companyId = $this->accounts->require($actorId, 'users_edit');
        $target = $this->subtree->node($actorId, $input->getTargetId());
        $this->accounts->assertRole($companyId, $input->getRoleId());
        if ($input->getEmail() === '') {
            throw new MembershipException(__('Enter the email, first name and last name.'));
        }

        $userId = $this->accounts->findCustomer($input->getEmail(), $websiteId);
        if ($userId !== 0) {
            $this->invite($userId, $companyId, $input);

            return (string) __('An invitation was sent to this customer. They join once they accept it.');
        }

        $userId = $this->create($input, $websiteId);
        $this->join($userId, $companyId, $input, (int) $target['structure_id']);

        return (string) __('The user was added.');
    }

    /**
     * Update the user service.
     *
     * @param int $actorId
     * @param int $userId
     * @param UserInput $input
     * @return void
     * @throws MembershipException
     */
    public function update(int $actorId, int $userId, UserInput $input): void
    {
        $companyId = $this->accounts->require($actorId, 'users_edit');
        $this->subtree->assertBelow($actorId, $userId);
        $this->accounts->assertRole($companyId, $input->getRoleId());
        $customer = $this->customers->getById($userId);
        if ($input->getFirstname() !== '') {
            if ($input->getLastname() !== '') {
                $customer->setFirstname($input->getFirstname());
                $customer->setLastname($input->getLastname());
                $this->customers->save($customer);
            }
        }

        $this->members->setDetails($userId, $input->getJobTitle(), $input->getTelephone());
        $this->account->setUserRole($userId, $input->getRoleId());
        $this->setActive($companyId, $userId, $input->isActive());
    }

    /**
     * Commerce keeps a removed user in the company, locked.
     *
     * @param int $actorId
     * @param int $userId
     * @return void
     */
    public function deactivate(int $actorId, int $userId): void
    {
        $companyId = $this->accounts->require($actorId, 'users_edit');
        $this->subtree->assertBelow($actorId, $userId);
        $this->setActive($companyId, $userId, false);
    }

    /**
     * The invited customer joins.
     *
     * @param int $customerId The signed in customer.
     * @param string $code
     * @return void
     * @throws MembershipException
     */
    public function accept(int $customerId, string $code): void
    {
        $values = $this->invitation->read($code);
        if ((int) ($values['customer'] ?? 0) !== $customerId) {
            throw new MembershipException(__('The invitation was sent to another account.'));
        }

        $input = new UserInput(
            '',
            '',
            '',
            (string) ($values['job'] ?? ''),
            (string) ($values['phone'] ?? ''),
            (int) ($values['role'] ?? 0)
        );
        $this->join($customerId, (int) ($values['company'] ?? 0), $input, 0);
    }

    /**
     * Invite the user service.
     *
     * @param int $userId
     * @param int $companyId
     * @param UserInput $input
     * @return void
     */
    private function invite(int $userId, int $companyId, UserInput $input): void
    {
        if ($this->members->find($userId) !== null) {
            throw new MembershipException(__('A customer with this email already belongs to a company.'));
        }

        $code = $this->invitation->code([
            'customer' => $userId,
            'company' => $companyId,
            'role' => $input->getRoleId(),
            'job' => $input->getJobTitle(),
            'phone' => $input->getTelephone(),
        ]);
        $this->mailer->send('commerce_company_invitation', $userId, [
            'company' => (string) $this->companies->get($companyId)->getCompanyName(),
            'link' => $this->mailer->link('company/invitation/index', ['code' => $code]),
        ]);
    }

    /**
     * Join the user service.
     *
     * @param int $userId
     * @param int $companyId
     * @param UserInput $input
     * @param int $targetId
     * @return void
     */
    private function join(int $userId, int $companyId, UserInput $input, int $targetId): void
    {
        $this->memberService->add($userId, $companyId, $input->getJobTitle());
        $this->members->setDetails($userId, $input->getJobTitle(), $input->getTelephone());
        $this->account->setUserRole($userId, $input->getRoleId());
        $this->account->setActive($userId, $input->isActive());
        if ($targetId === 0) {
            return;
        }

        $this->structureService->place($userId, $targetId);
    }

    /**
     * Set active.
     *
     * @param int $companyId
     * @param int $userId
     * @param bool $active
     * @return void
     */
    private function setActive(int $companyId, int $userId, bool $active): void
    {
        $member = $this->members->find($userId);
        if ((bool) ($member['status'] ?? false) === $active) {
            return;
        }

        $this->account->setActive($userId, $active);
        $this->mailer->send($active ? 'commerce_company_user_active' : 'commerce_company_user_locked', $userId, [
            'company' => (string) $this->companies->get($companyId)->getCompanyName(),
        ]);
    }

    /**
     * Create the user service.
     *
     * @param UserInput $input
     * @param int $websiteId
     * @return int
     */
    private function create(UserInput $input, int $websiteId): int
    {
        if ($input->getFirstname() === '') {
            throw new MembershipException(__('Enter the email, first name and last name.'));
        }

        if ($input->getLastname() === '') {
            throw new MembershipException(__('Enter the email, first name and last name.'));
        }

        $customer = $this->customerFactory->create();
        $customer->setEmail($input->getEmail());
        $customer->setFirstname($input->getFirstname());
        $customer->setLastname($input->getLastname());
        $customer->setWebsiteId($websiteId);

        return (int) $this->accountManagement->createAccount($customer)->getId();
    }
}
