<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Api\PermissionCheckerInterface;
use CommerceMigration\Company\Exception\MembershipException;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Model\StatusPool;

/**
 * Decides whether a member of a company may place an order.
 */
class OrderGuard
{
    /** @var \CommerceMigration\Company\Model\ResourceModel\Member */
    private Member $members;

    /** @var \CommerceMigration\Company\Api\CompanyRepositoryInterface */
    private CompanyRepositoryInterface $companies;

    /** @var \CommerceMigration\Company\Model\StatusPool */
    private StatusPool $statuses;

    /** @var \CommerceMigration\Company\Api\PermissionCheckerInterface */
    private PermissionCheckerInterface $permissions;

    /**
     * Constructor.
     *
     * @param Member $members
     * @param CompanyRepositoryInterface $companies
     * @param StatusPool $statuses
     * @param PermissionCheckerInterface $permissions
     */
    public function __construct(
        Member $members,
        CompanyRepositoryInterface $companies,
        StatusPool $statuses,
        PermissionCheckerInterface $permissions
    ) {
        $this->members = $members;
        $this->companies = $companies;
        $this->statuses = $statuses;
        $this->permissions = $permissions;
    }

    private const RESOURCE = 'Magento_Sales::place_order';

    /**
     * Assert may order.
     *
     * @param int $customerId
     * @return void
     * @throws MembershipException
     * @param int|null $websiteId The website ordered on; null for the website of the request.
     */
    public function assertMayOrder(int $customerId, ?int $websiteId = null): void
    {
        $member = $customerId === 0 ? null : $this->members->find($customerId);
        if ($member === null) {
            return;
        }

        if ((int) $member['company_id'] === 0) {
            return;
        }

        $company = $this->companies->get((int) $member['company_id']);
        if (!$this->statuses->canOrder((int) $company->getStatus(), $websiteId)) {
            throw new MembershipException(__('Your company cannot place orders at the moment.'));
        }

        if (!$this->permissions->isAllowed($customerId, self::RESOURCE)) {
            throw new MembershipException(__('You are not allowed to place orders for your company.'));
        }
    }
}
