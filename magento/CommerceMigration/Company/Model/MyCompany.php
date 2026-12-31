<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Api\MyCompanyInterface;
use CommerceMigration\Company\Model\ResourceModel\Account;
use CommerceMigration\Company\Service\AccountService;
use CommerceMigration\Company\Service\SubtreeService;

/**
 * The API side of a member's company.
 */
class MyCompany implements MyCompanyInterface
{
    /** @var \CommerceMigration\Company\Service\AccountService */
    private AccountService $service;

    /** @var \CommerceMigration\Company\Api\CompanyRepositoryInterface */
    private CompanyRepositoryInterface $companies;

    /** @var \CommerceMigration\Company\Model\ResourceModel\Account */
    private Account $accounts;

    /** @var SubtreeService */
    private SubtreeService $subtree;

    /**
     * Constructor.
     *
     * @param AccountService $service
     * @param CompanyRepositoryInterface $companies
     * @param Account $accounts
     * @param SubtreeService $subtree
     */
    public function __construct(
        AccountService $service,
        CompanyRepositoryInterface $companies,
        Account $accounts,
        SubtreeService $subtree
    ) {
        $this->service = $service;
        $this->companies = $companies;
        $this->accounts = $accounts;
        $this->subtree = $subtree;
    }

    /**
     * @inheritdoc
     */
    public function getCompany(int $customerId): array
    {
        $company = $this->companies->get($this->service->require($customerId, 'view_account'));

        return [[
            'id' => (int) $company->getId(),
            'name' => (string) $company->getCompanyName(),
            'legal_name' => (string) $company->getLegalName(),
            'email' => (string) $company->getCompanyEmail(),
            'status' => (int) $company->getStatus(),
        ]];
    }

    /**
     * @inheritdoc
     */
    public function getUsers(int $customerId): array
    {
        $users = [];
        $companyId = $this->service->require($customerId, 'users_view');
        $ids = $this->subtree->userIds($customerId);
        foreach ($this->accounts->users($companyId, $ids, 1, max(1, count($ids))) as $user) {
            $users[] = [
                'id' => (int) $user['customer_id'],
                'email' => (string) $user['email'],
                'name' => trim($user['firstname'] . ' ' . $user['lastname']),
                'job_title' => (string) $user['job_title'],
                'active' => (bool) $user['status'],
            ];
        }

        return $users;
    }
}
