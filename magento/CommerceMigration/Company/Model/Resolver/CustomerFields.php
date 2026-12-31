<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\Resolver;

use CommerceMigration\Company\Model\ResourceModel\Account;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Model\ResourceModel\Structure;
use CommerceMigration\Company\Model\ResourceModel\Team;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * What a customer is inside the company.
 */
class CustomerFields implements ResolverInterface
{
    /** @var CompanyData */
    private CompanyData $data;

    /** @var Member */
    private Member $members;

    /** @var Account */
    private Account $accounts;

    /** @var Structure */
    private Structure $structure;

    /** @var Team */
    private Team $teams;

    /**
     * Constructor.
     *
     * @param CompanyData $data
     * @param Member $members
     * @param Account $accounts
     * @param Structure $structure
     * @param Team $teams
     */
    public function __construct(
        CompanyData $data,
        Member $members,
        Account $accounts,
        Structure $structure,
        Team $teams
    ) {
        $this->data = $data;
        $this->members = $members;
        $this->accounts = $accounts;
        $this->structure = $structure;
        $this->teams = $teams;
    }

    /**
     * @inheritdoc
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        if (!isset($value['model'])) {
            return null;
        }

        $customerId = (int) $value['model']->getId();
        $member = $this->members->find($customerId);
        if ($member === null) {
            return null;
        }

        switch ($field->getName()) {
            case 'job_title':
                return $member['job_title'];
            case 'telephone':
                return $member['telephone'];
            case 'status':
                return (int) $member['status'] === 1 ? 'ACTIVE' : 'INACTIVE';
            case 'role':
                foreach ($this->accounts->users((int) $member['company_id'], [$customerId]) as $user) {
                    $role = $this->accounts->role((int) $user['role_id']);

                    return $role === null ? null : $this->data->role($role);
                }

                return null;
            default:
                $node = $this->structure->findByCustomer($customerId);
                $parent = $node === null ? null : $this->structure->find((int) $node['parent_id']);
                if ($parent === null) {
                    return null;
                }

                if ((int) $parent['entity_type'] !== 1) {
                    return null;
                }

                return $this->data->team((array) $this->teams->find((int) $parent['entity_id']));
        }
    }
}
