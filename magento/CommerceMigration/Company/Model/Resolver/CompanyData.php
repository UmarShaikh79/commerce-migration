<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\Resolver;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Model\ResourceModel\Account;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\CustomerGraphQl\Model\Customer\ExtractCustomerData;

/**
 * The shapes the company GraphQL types are answered in.
 */
class CompanyData
{
    /** @var CompanyRepositoryInterface */
    private CompanyRepositoryInterface $companies;

    /** @var CompanyContext */
    private CompanyContext $context;

    /** @var Account */
    private Account $accounts;

    /** @var CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /** @var ExtractCustomerData */
    private ExtractCustomerData $customerData;

    /**
     * Constructor.
     *
     * @param CompanyRepositoryInterface $companies
     * @param CompanyContext $context
     * @param Account $accounts
     * @param CustomerRepositoryInterface $customers
     * @param ExtractCustomerData $customerData
     */
    public function __construct(
        CompanyRepositoryInterface $companies,
        CompanyContext $context,
        Account $accounts,
        CustomerRepositoryInterface $customers,
        ExtractCustomerData $customerData
    ) {
        $this->companies = $companies;
        $this->context = $context;
        $this->accounts = $accounts;
        $this->customers = $customers;
        $this->customerData = $customerData;
    }

    /**
     * Company the company data.
     *
     * @param int $companyId
     * @return array<string, mixed>
     */
    public function company(int $companyId): array
    {
        $company = $this->companies->get($companyId);

        return [
            'company_id' => $companyId,
            'id' => $this->context->encode($companyId),
            'name' => $company->getData('company_name'),
            'email' => $company->getData('company_email'),
            'legal_name' => $company->getData('legal_name'),
            'vat_tax_id' => $company->getData('vat_tax_id'),
            'reseller_id' => $company->getData('reseller_id'),
            'legal_address' => [
                'street' => explode("\n", (string) $company->getData('street')),
                'city' => $company->getData('city'),
                'region' => ['region' => $company->getData('region'), 'region_id' => $company->getData('region_id')],
                'country_code' => $company->getData('country_id'),
                'postcode' => $company->getData('postcode'),
                'telephone' => $company->getData('telephone'),
            ],
        ];
    }

    /**
     * Customer the company data.
     *
     * @param int $customerId
     * @return array<string, mixed>
     */
    public function customer(int $customerId): array
    {
        return $this->customerData->execute($this->customers->getById($customerId));
    }

    /**
     * Role the company data.
     *
     * @param array<string,mixed> $role Row of company_roles.
     * @return array<string, mixed>
     */
    public function role(array $role): array
    {
        $permissions = [];
        foreach ($this->accounts->allowed((int) $role['role_id']) as $resource) {
            $permissions[] = ['id' => $resource, 'text' => $resource, 'sort_order' => 0, 'children' => []];
        }

        return [
            'id' => $this->context->encode($role['role_id']),
            'name' => $role['role_name'],
            'users_count' => count($this->accounts->roleUserIds((int) $role['role_id'])),
            'permissions' => $permissions,
        ];
    }

    /**
     * Team the company data.
     *
     * @param array<string,mixed> $team Row of company_team.
     * @return array<string, mixed>
     */
    public function team(array $team): array
    {
        return [
            'graphql_type' => 'CompanyTeam',
            'id' => $this->context->encode($team['team_id']),
            'name' => $team['name'],
            'description' => $team['description'],
        ];
    }
}
