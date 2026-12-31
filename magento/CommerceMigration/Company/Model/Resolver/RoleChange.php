<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\Resolver;

use CommerceMigration\Company\Model\ResourceModel\Account;
use CommerceMigration\Company\Service\AccountService;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * The role mutations.
 */
class RoleChange implements ResolverInterface
{
    /** @var CompanyContext */
    private CompanyContext $company;

    /** @var CompanyData */
    private CompanyData $data;

    /** @var AccountService */
    private AccountService $accounts;

    /** @var Account */
    private Account $account;

    /**
     * Constructor.
     *
     * @param CompanyContext $company
     * @param CompanyData $data
     * @param AccountService $accounts
     * @param Account $account
     */
    public function __construct(
        CompanyContext $company,
        CompanyData $data,
        AccountService $accounts,
        Account $account
    ) {
        $this->company = $company;
        $this->data = $data;
        $this->accounts = $accounts;
        $this->account = $account;
    }

    /**
     * @inheritdoc
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $customerId = $this->company->customerId($context);
        $input = (array) ($args['input'] ?? []);
        try {
            if ($field->getName() === 'deleteCompanyRole') {
                $this->accounts->deleteRole($customerId, $this->company->decode((string) $args['id']));

                return ['success' => true];
            }

            $roleId = $this->company->decode($input['id'] ?? null);
            $stored = $roleId === 0 ? null : $this->account->role($roleId);
            $allowed = $input['permissions'] ?? ($roleId === 0 ? [] : $this->account->allowed($roleId));
            $roleId = $this->accounts->saveRole(
                $customerId,
                $roleId,
                (string) ($input['name'] ?? $stored['role_name'] ?? ''),
                (array) $allowed
            );

            return ['role' => $this->data->role((array) $this->account->role($roleId))];
        } catch (LocalizedException $exception) {
            throw new GraphQlInputException(__($exception->getMessage()));
        }
    }
}
