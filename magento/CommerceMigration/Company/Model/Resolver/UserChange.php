<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\Resolver;

use CommerceMigration\Company\Data\UserInput;
use CommerceMigration\Company\Model\ResourceModel\Account;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Service\AccountService;
use CommerceMigration\Company\Service\UserService;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The company user mutations.
 */
class UserChange implements ResolverInterface
{
    /** @var CompanyContext */
    private CompanyContext $company;

    /** @var CompanyData */
    private CompanyData $data;

    /** @var UserService */
    private UserService $users;

    /** @var AccountService */
    private AccountService $accounts;

    /** @var Member */
    private Member $members;

    /** @var Account */
    private Account $account;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /**
     * Constructor.
     *
     * @param CompanyContext $company
     * @param CompanyData $data
     * @param UserService $users
     * @param AccountService $accounts
     * @param Member $members
     * @param Account $account
     * @param StoreManagerInterface $stores
     */
    public function __construct(
        CompanyContext $company,
        CompanyData $data,
        UserService $users,
        AccountService $accounts,
        Member $members,
        Account $account,
        StoreManagerInterface $stores
    ) {
        $this->company = $company;
        $this->data = $data;
        $this->users = $users;
        $this->accounts = $accounts;
        $this->members = $members;
        $this->account = $account;
        $this->stores = $stores;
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
            if ($field->getName() === 'deleteCompanyUser') {
                $this->users->deactivate($customerId, $this->company->decode((string) $args['id']));

                return ['success' => true];
            }

            if ($field->getName() === 'createCompanyUser') {
                $websiteId = (int) $this->stores->getStore()->getWebsiteId();
                $this->users->add($customerId, $this->input($input, 0), $websiteId);
                $userId = $this->accounts->findCustomer(trim((string) $input['email']), $websiteId);

                return ['user' => $this->data->customer($userId)];
            }

            $userId = $this->company->decode((string) $input['id']);
            $this->users->update($customerId, $userId, $this->input($input, $userId));

            return ['user' => $this->data->customer($userId)];
        } catch (LocalizedException $exception) {
            throw new GraphQlInputException(__($exception->getMessage()));
        }
    }

    /**
     * What was not sent stays as it is.
     *
     * @param array $input
     * @param int $userId 0 for a new user.
     * @return UserInput
     */
    private function input(array $input, int $userId): UserInput
    {
        $member = $userId === 0 ? null : $this->members->find($userId);
        $roleId = 0;
        if ($member !== null) {
            foreach ($this->account->users((int) $member['company_id'], [$userId]) as $user) {
                $roleId = (int) $user['role_id'];
            }
        }

        return new UserInput(
            trim((string) ($input['email'] ?? '')),
            trim((string) ($input['firstname'] ?? '')),
            trim((string) ($input['lastname'] ?? '')),
            (string) ($input['job_title'] ?? $member['job_title'] ?? ''),
            (string) ($input['telephone'] ?? $member['telephone'] ?? ''),
            isset($input['role_id']) ? $this->company->decode((string) $input['role_id']) : $roleId,
            isset($input['status']) ? $input['status'] === 'ACTIVE' : (bool) ($member['status'] ?? true),
            $this->company->decode($input['target_id'] ?? null)
        );
    }
}
