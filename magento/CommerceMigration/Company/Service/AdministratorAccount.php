<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use CommerceMigration\Company\Model\ResourceModel\CustomerAccount;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;

/**
 * Creates the administrator's account when the store enters an email nobody has yet.
 */
class AdministratorAccount
{
    /** @var CustomerAccount */
    private CustomerAccount $accounts;

    /** @var CustomerInterfaceFactory */
    private CustomerInterfaceFactory $customerFactory;

    /** @var AccountManagementInterface */
    private AccountManagementInterface $accountManagement;

    /**
     * Constructor.
     *
     * @param CustomerAccount $accounts
     * @param CustomerInterfaceFactory $customerFactory
     * @param AccountManagementInterface $accountManagement
     */
    public function __construct(
        CustomerAccount $accounts,
        CustomerInterfaceFactory $customerFactory,
        AccountManagementInterface $accountManagement
    ) {
        $this->accounts = $accounts;
        $this->customerFactory = $customerFactory;
        $this->accountManagement = $accountManagement;
    }

    /**
     * Does nothing without both names: saving then reports the unknown email.
     *
     * @param array $post The company form.
     * @return void
     */
    public function ensure(array $post): void
    {
        $email = trim((string) ($post['administrator_email'] ?? ''));
        $firstname = trim((string) ($post['administrator_firstname'] ?? ''));
        $lastname = trim((string) ($post['administrator_lastname'] ?? ''));
        $websiteId = (int) ($post['website_id'] ?? 0);
        if ($email === '') {
            return;
        }

        if ($firstname === '') {
            return;
        }

        if ($lastname === '') {
            return;
        }

        if ($this->accounts->findId($email, $websiteId)) {
            return;
        }

        $customer = $this->customerFactory->create();
        $customer->setEmail($email);
        $customer->setFirstname($firstname);
        $customer->setLastname($lastname);
        $customer->setWebsiteId($websiteId);
        $this->accountManagement->createAccount($customer);
    }
}
