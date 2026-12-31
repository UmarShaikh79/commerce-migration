<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Plugin;

use CommerceMigration\Company\Api\Data\CustomerCompanyInterface;
use CommerceMigration\Company\Api\Data\CustomerCompanyInterfaceFactory;
use CommerceMigration\Company\Model\ResourceModel\Account;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Service\MemberService;
use Magento\Authorization\Model\UserContextInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerExtensionFactory;
use Magento\Customer\Api\Data\CustomerInterface;

/**
 * company_attributes of a customer in the API. Only the store's own users and integrations may set them: a shopper
 * must never put an account into a company.
 */
class CustomerCompanyAttributes
{
    /** @var Member */
    private Member $members;

    /** @var MemberService */
    private MemberService $memberService;

    /** @var Account */
    private Account $accounts;

    /** @var UserContextInterface */
    private UserContextInterface $caller;

    /** @var CustomerExtensionFactory */
    private CustomerExtensionFactory $extensionFactory;

    /** @var CustomerCompanyInterfaceFactory */
    private CustomerCompanyInterfaceFactory $companyFactory;

    /**
     * Constructor.
     *
     * @param Member $members
     * @param MemberService $memberService
     * @param Account $accounts
     * @param UserContextInterface $caller
     * @param CustomerExtensionFactory $extensionFactory
     * @param CustomerCompanyInterfaceFactory $companyFactory
     */
    public function __construct(
        Member $members,
        MemberService $memberService,
        Account $accounts,
        UserContextInterface $caller,
        CustomerExtensionFactory $extensionFactory,
        CustomerCompanyInterfaceFactory $companyFactory
    ) {
        $this->members = $members;
        $this->memberService = $memberService;
        $this->accounts = $accounts;
        $this->caller = $caller;
        $this->extensionFactory = $extensionFactory;
        $this->companyFactory = $companyFactory;
    }

    /**
     * Runs after get().
     *
     * @param CustomerRepositoryInterface $subject
     * @param CustomerInterface $customer
     * @return CustomerInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGet(CustomerRepositoryInterface $subject, CustomerInterface $customer)
    {
        $this->add($customer);

        return $customer;
    }

    /**
     * Runs after getById().
     *
     * @param CustomerRepositoryInterface $subject
     * @param CustomerInterface $customer
     * @return CustomerInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetById(CustomerRepositoryInterface $subject, CustomerInterface $customer)
    {
        $this->add($customer);

        return $customer;
    }

    /**
     * Runs around save().
     *
     * @param CustomerRepositoryInterface $subject
     * @param callable $proceed
     * @param CustomerInterface $customer
     * @param string|null $passwordHash
     * @return CustomerInterface
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function aroundSave(
        CustomerRepositoryInterface $subject,
        callable $proceed,
        CustomerInterface $customer,
        $passwordHash = null
    ) {
        $extension = $customer->getExtensionAttributes();
        $sent = $extension ? $extension->getCompanyAttributes() : null;
        $saved = $proceed($customer, $passwordHash);
        $types = [UserContextInterface::USER_TYPE_ADMIN, UserContextInterface::USER_TYPE_INTEGRATION];
        if ($sent === null) {
            return $saved;
        }

        if (!in_array($this->caller->getUserType(), $types, true)) {
            return $saved;
        }

        $this->apply((int) $saved->getId(), $sent);
        $this->add($saved);

        return $saved;
    }

    /**
     * Apply the customer company attributes.
     *
     * @param int $customerId
     * @param CustomerCompanyInterface $sent
     * @return void
     */
    private function apply(int $customerId, CustomerCompanyInterface $sent): void
    {
        $member = $this->members->find($customerId);
        if ($member === null) {
            if ((int) $sent->getCompanyId() !== 0) {
                $this->memberService->add($customerId, (int) $sent->getCompanyId(), (string) $sent->getJobTitle());
                $member = $this->members->find($customerId);
            }
        }

        if ($member === null) {
            return;
        }

        $this->members->setDetails(
            $customerId,
            (string) ($sent->getJobTitle() ?? $member['job_title']),
            (string) ($sent->getTelephone() ?? $member['telephone'])
        );
        if ($sent->getStatus() !== null) {
            $this->accounts->setActive($customerId, (bool) (int) $sent->getStatus());
        }
    }

    /**
     * Add the customer company attributes.
     *
     * @param CustomerInterface $customer
     * @return void
     */
    private function add(CustomerInterface $customer): void
    {
        $member = $this->members->find((int) $customer->getId());
        if ($member === null) {
            return;
        }

        if ((int) $member['company_id'] === 0) {
            return;
        }

        $company = $this->companyFactory->create();
        $company->setCustomerId((int) $customer->getId());
        $company->setCompanyId((int) $member['company_id']);
        $company->setJobTitle((string) $member['job_title']);
        $company->setStatus((int) $member['status']);
        $company->setTelephone((string) ($member['telephone'] ?? ''));
        $extension = $customer->getExtensionAttributes() ?: $this->extensionFactory->create();
        $extension->setCompanyAttributes($company);
        $customer->setExtensionAttributes($extension);
    }
}
