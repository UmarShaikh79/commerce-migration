<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\Resolver;

use CommerceMigration\Company\Exception\MembershipException;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Service\AccountService;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Query\Uid;

/**
 * Who is asking, in the company GraphQL calls.
 */
class CompanyContext
{
    /** @var Member */
    private Member $members;

    /** @var AccountService */
    private AccountService $accounts;

    /** @var Uid */
    private Uid $uid;

    /**
     * Constructor.
     *
     * @param Member $members
     * @param AccountService $accounts
     * @param Uid $uid
     */
    public function __construct(
        Member $members,
        AccountService $accounts,
        Uid $uid
    ) {
        $this->members = $members;
        $this->accounts = $accounts;
        $this->uid = $uid;
    }

    /**
     * Customer id.
     *
     * @param \Magento\GraphQl\Model\Query\ContextInterface $context
     * @return int
     * @throws GraphQlAuthorizationException
     */
    public function customerId($context): int
    {
        if (!$context->getExtensionAttributes()->getIsCustomer()) {
            throw new GraphQlAuthorizationException(__('The current customer isn\'t authorized.'));
        }

        return (int) $context->getUserId();
    }

    /**
     * Company id.
     *
     * @param int $customerId
     * @return int
     * @throws GraphQlAuthorizationException
     */
    public function companyId(int $customerId): int
    {
        $member = $this->members->find($customerId);
        if ($member === null) {
            throw new GraphQlAuthorizationException(__('You are not a company user.'));
        }

        if ((int) $member['company_id'] === 0) {
            throw new GraphQlAuthorizationException(__('You are not a company user.'));
        }

        return (int) $member['company_id'];
    }

    /**
     * Require the company context.
     *
     * @param int $customerId
     * @param string $right
     * @return int The company.
     * @throws GraphQlAuthorizationException
     */
    public function require(int $customerId, string $right): int
    {
        try {
            return $this->accounts->require($customerId, $right);
        } catch (MembershipException $exception) {
            throw new GraphQlAuthorizationException(__($exception->getMessage()));
        }
    }

    /**
     * Encode the company context.
     *
     * @param int|string $id
     * @return string
     */
    public function encode($id): string
    {
        return $this->uid->encode((string) $id);
    }

    /**
     * Decode the company context.
     *
     * @param string|null $uid
     * @return int 0 when none was sent.
     */
    public function decode(?string $uid): int
    {
        return $uid === null || $uid === '' ? 0 : (int) $this->uid->decode($uid);
    }
}
