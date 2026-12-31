<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\Resolver;

use CommerceMigration\Company\Model\ResourceModel\Account;
use CommerceMigration\Company\Model\ResourceModel\Company;
use CommerceMigration\Company\Model\ResourceModel\CustomerAccount;
use CommerceMigration\Company\Model\ResourceModel\Member;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Whether an email or role name is still free.
 */
class Availability implements ResolverInterface
{
    /** @var CompanyContext */
    private CompanyContext $company;

    /** @var Company */
    private Company $companies;

    /** @var CustomerAccount */
    private CustomerAccount $customers;

    /** @var Member */
    private Member $members;

    /** @var Account */
    private Account $accounts;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /**
     * Constructor.
     *
     * @param CompanyContext $company
     * @param Company $companies
     * @param CustomerAccount $customers
     * @param Member $members
     * @param Account $accounts
     * @param StoreManagerInterface $stores
     */
    public function __construct(
        CompanyContext $company,
        Company $companies,
        CustomerAccount $customers,
        Member $members,
        Account $accounts,
        StoreManagerInterface $stores
    ) {
        $this->company = $company;
        $this->companies = $companies;
        $this->customers = $customers;
        $this->members = $members;
        $this->accounts = $accounts;
        $this->stores = $stores;
    }

    /**
     * @inheritdoc
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        if ($field->getName() === 'isCompanyRoleNameAvailable') {
            $companyId = $this->company->companyId($this->company->customerId($context));
            $names = array_map('strtolower', array_column($this->accounts->roles($companyId), 'role_name'));

            return ['is_role_name_available' => !in_array(strtolower(trim((string) $args['name'])), $names, true)];
        }

        $email = trim((string) ($args['email'] ?? ''));
        if ($email === '') {
            throw new GraphQlInputException(__('Enter an email.'));
        }

        if ($field->getName() === 'isCompanyEmailAvailable') {
            return ['is_email_available' => !$this->companies->isEmailUsed($email, 0)];
        }

        $customerId = $this->customers->findId($email, (int) $this->stores->getStore()->getWebsiteId());
        if ($field->getName() === 'isCompanyAdminEmailAvailable') {
            return ['is_email_available' => $customerId === 0];
        }

        return ['is_email_available' => $customerId === 0 || $this->members->find($customerId) === null];
    }
}
