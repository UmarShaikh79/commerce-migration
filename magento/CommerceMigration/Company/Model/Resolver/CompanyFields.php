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
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Model\ResourceModel\Team;
use CommerceMigration\Company\Model\ResourcePool;
use CommerceMigration\Company\Model\Source\Permissions;
use CommerceMigration\Company\Service\MethodFilter;
use CommerceMigration\Company\Service\SubtreeService;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Payment\Model\Config;
use Magento\User\Model\UserFactory;

/**
 * The parts of a company that need their own reading and rights.
 */
class CompanyFields implements ResolverInterface
{
    /** @var CompanyContext */
    private CompanyContext $company;

    /** @var CompanyData */
    private CompanyData $data;

    /** @var CompanyRepositoryInterface */
    private CompanyRepositoryInterface $companies;

    /** @var Account */
    private Account $accounts;

    /** @var Member */
    private Member $members;

    /** @var Team */
    private Team $teams;

    /** @var ResourcePool */
    private ResourcePool $resources;

    /** @var Permissions */
    private Permissions $permissions;

    /** @var SubtreeService */
    private SubtreeService $subtree;

    /** @var MethodFilter */
    private MethodFilter $methods;

    /** @var Config */
    private Config $payments;

    /** @var UserFactory */
    private UserFactory $users;

    /**
     * Constructor.
     *
     * @param CompanyContext $company
     * @param CompanyData $data
     * @param CompanyRepositoryInterface $companies
     * @param Account $accounts
     * @param Member $members
     * @param Team $teams
     * @param ResourcePool $resources
     * @param Permissions $permissions
     * @param SubtreeService $subtree
     * @param MethodFilter $methods
     * @param Config $payments
     * @param UserFactory $users
     */
    public function __construct(
        CompanyContext $company,
        CompanyData $data,
        CompanyRepositoryInterface $companies,
        Account $accounts,
        Member $members,
        Team $teams,
        ResourcePool $resources,
        Permissions $permissions,
        SubtreeService $subtree,
        MethodFilter $methods,
        Config $payments,
        UserFactory $users
    ) {
        $this->company = $company;
        $this->data = $data;
        $this->companies = $companies;
        $this->accounts = $accounts;
        $this->members = $members;
        $this->teams = $teams;
        $this->resources = $resources;
        $this->permissions = $permissions;
        $this->subtree = $subtree;
        $this->methods = $methods;
        $this->payments = $payments;
        $this->users = $users;
    }

    /**
     * @inheritdoc
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $customerId = $this->company->customerId($context);
        $companyId = $this->company->companyId($customerId);
        if ((int) ($value['company_id'] ?? 0) !== $companyId) {
            throw new GraphQlAuthorizationException(__('You are not allowed to do this.'));
        }

        switch ($field->getName()) {
            case 'company_admin':
                return $this->data->customer((int) $this->companies->get($companyId)->getAdministratorId());
            case 'sales_representative':
                return $this->representative($customerId, $companyId);
            case 'payment_methods':
                $codes = array_keys($this->payments->getActiveMethods());

                return array_values(array_filter(
                    $codes,
                    fn ($code) => $this->methods->isAllowed('payment', $customerId, (string) $code)
                ));
            case 'users':
                return $this->userList($customerId, $companyId, (array) $args);
            case 'user':
                $this->company->require($customerId, 'users_view');
                $userId = $this->company->decode((string) $args['id']);
                if ($this->company->companyId($userId) !== $companyId) {
                    throw new GraphQlAuthorizationException(__('You are not allowed to do this.'));
                }

                return $this->data->customer($userId);
            case 'roles':
                return $this->roleList($customerId, $companyId, (array) $args);
            case 'role':
                $this->company->require($customerId, 'roles_view');

                return $this->role($companyId, $this->company->decode((string) $args['id']));
            case 'acl_resources':
                return $this->resourceTree();
            case 'structure':
                return $this->structure($customerId, (array) $args);
            default:
                return $this->team($customerId, $this->company->decode((string) $args['id']));
        }
    }

    /**
     * Representative the company fields.
     *
     * @param int $customerId
     * @param int $companyId
     * @return array<string, mixed>|null
     */
    private function representative(int $customerId, int $companyId): ?array
    {
        $this->company->require($customerId, 'contacts');
        $user = $this->users->create()->load((int) $this->companies->get($companyId)->getSalesRepresentativeId());
        if (!$user->getId()) {
            return null;
        }

        return [
            'email' => $user->getEmail(),
            'firstname' => $user->getFirstName(),
            'lastname' => $user->getLastName(),
        ];
    }

    /**
     * User list.
     *
     * @param int $customerId
     * @param int $companyId
     * @param array $args
     * @return array<string, mixed>
     */
    private function userList(int $customerId, int $companyId, array $args): array
    {
        $this->company->require($customerId, 'users_view');
        $size = max(1, min(100, (int) ($args['pageSize'] ?? 20)));
        $page = max(1, (int) ($args['currentPage'] ?? 1));
        $ids = $this->subtree->userIds($customerId);
        if (isset($args['filter']['status'])) {
            $active = $args['filter']['status'] === 'ACTIVE';
            $ids = array_values(array_filter($ids, function (int $id) use ($active) {
                return (bool) ($this->members->find($id)['status'] ?? false) === $active;
            }));
        }

        $items = [];
        foreach ($this->accounts->users($companyId, $ids, $page, $size) as $user) {
            $items[] = $this->data->customer((int) $user['customer_id']);
        }

        return $this->page($items, count($ids), $size, $page);
    }

    /**
     * Role list.
     *
     * @param int $customerId
     * @param int $companyId
     * @param array $args
     * @return array<string, mixed>
     */
    private function roleList(int $customerId, int $companyId, array $args): array
    {
        $this->company->require($customerId, 'roles_view');
        $size = max(1, min(100, (int) ($args['pageSize'] ?? 20)));
        $page = max(1, (int) ($args['currentPage'] ?? 1));
        $roles = $this->accounts->roles($companyId);
        $items = array_map([$this->data, 'role'], array_slice($roles, ($page - 1) * $size, $size));

        return $this->page($items, count($roles), $size, $page);
    }

    /**
     * Page the company fields.
     *
     * @param array $items
     * @param int $total
     * @param int $size
     * @param int $page
     * @return array<string, mixed>
     */
    private function page(array $items, int $total, int $size, int $page): array
    {
        return [
            'items' => $items,
            'total_count' => $total,
            'page_info' => ['page_size' => $size, 'current_page' => $page, 'total_pages' => (int) ceil($total / $size)],
        ];
    }

    /**
     * Role the company fields.
     *
     * @param int $companyId
     * @param int $roleId
     * @return array<string, mixed>
     */
    private function role(int $companyId, int $roleId): array
    {
        $role = $this->accounts->role($roleId);
        if ($role === null) {
            throw new GraphQlInputException(__('The role does not exist.'));
        }

        if ((int) $role['company_id'] !== $companyId) {
            throw new GraphQlInputException(__('The role does not exist.'));
        }

        return $this->data->role($role);
    }

    /**
     * Resource tree.
     *
     * @return array<int, array<string, mixed>>
     */
    private function resourceTree(): array
    {
        $tree = [];
        $last = [];
        $order = 0;
        foreach ($this->permissions->rows($this->resources->all()) as $resource => [$label, $depth]) {
            $node = ['id' => $resource, 'text' => __($label), 'sort_order' => $order += 10, 'children' => []];
            $hasParent = $depth === 0 ? false : isset($last[$depth - 1]);
            if (!$hasParent) {
                $tree[] = $node;
                $last = [&$tree[count($tree) - 1]];
                continue;
            }

            $last[$depth - 1]['children'][] = $node;
            $last[$depth] = &$last[$depth - 1]['children'][count($last[$depth - 1]['children']) - 1];
        }

        return $tree;
    }

    /**
     * Structure the company fields.
     *
     * @param int $customerId
     * @param array $args
     * @return array<string, mixed>
     */
    private function structure(int $customerId, array $args): array
    {
        $this->company->require($customerId, 'users_view');
        $nodes = $this->subtree->nodes($customerId);
        $rootId = $this->company->decode($args['rootId'] ?? null);
        $root = $rootId === 0 ? ($nodes[0] ?? null) : $this->subtree->node($customerId, $rootId);
        $items = [];
        foreach ($root === null ? [] : $nodes as $node) {
            $isBelow = str_starts_with($node['path'] . '/', $root['path'] . '/');
            $depth = substr_count((string) $node['path'], '/') - substr_count((string) $root['path'], '/');
            if (!$isBelow) {
                continue;
            }

            if ($depth > (int) ($args['depth'] ?? 10)) {
                continue;
            }

            $entity = (int) $node['entity_type'] === 1
                ? $this->data->team((array) $this->teams->find((int) $node['entity_id']))
                : $this->data->customer((int) $node['entity_id']) + ['graphql_type' => 'Customer'];
            $items[] = [
                'id' => $this->company->encode($node['structure_id']),
                'parent_id' => $this->company->encode($node['parent_id']),
                'entity' => $entity,
            ];
        }

        return ['items' => $items];
    }

    /**
     * Team the company fields.
     *
     * @param int $customerId
     * @param int $teamId
     * @return array<string, mixed>
     */
    private function team(int $customerId, int $teamId): array
    {
        $this->company->require($customerId, 'users_view');
        foreach ($this->subtree->nodes($customerId) as $node) {
            if ((int) $node['entity_type'] !== 1) {
                continue;
            }

            if ((int) $node['entity_id'] !== $teamId) {
                continue;
            }

            return $this->data->team((array) $this->teams->find($teamId));
        }

        throw new GraphQlInputException(__('The team does not exist.'));
    }
}
