<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Service;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Api\PermissionCheckerInterface;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Model\StatusPool;

/**
 * Which company a customer buys for, and whether on account.
 */
class CompanyResolver
{
    public const PAY = 'Magento_Sales::payment_account';

    /** @var \CommerceMigration\Company\Model\ResourceModel\Member */
    private Member $members;

    /** @var \CommerceMigration\Company\Api\CompanyRepositoryInterface */
    private CompanyRepositoryInterface $companies;

    /** @var \CommerceMigration\Company\Api\PermissionCheckerInterface */
    private PermissionCheckerInterface $permissions;

    /** @var \CommerceMigration\Company\Model\StatusPool */
    private StatusPool $statuses;

    /**
     * Constructor.
     *
     * @param Member $members
     * @param CompanyRepositoryInterface $companies
     * @param PermissionCheckerInterface $permissions
     * @param StatusPool $statuses
     */
    public function __construct(
        Member $members,
        CompanyRepositoryInterface $companies,
        PermissionCheckerInterface $permissions,
        StatusPool $statuses
    ) {
        $this->members = $members;
        $this->companies = $companies;
        $this->permissions = $permissions;
        $this->statuses = $statuses;
    }

    /**
     * The company id, 0 when the customer may not do this for one.
     *
     * @param int $customerId
     * @param string $permission
     * @return int
     */
    public function companyFor(int $customerId, string $permission): int
    {
        if ($customerId === 0) {
            return 0;
        }

        if (!$this->permissions->isAllowed($customerId, $permission)) {
            return 0;
        }

        return (int) ($this->members->find($customerId)['company_id'] ?? 0);
    }

    /**
     * The company that may pay on account, 0 when none.
     *
     * @param int $customerId
     * @return int
     */
    public function payer(int $customerId): int
    {
        $companyId = $this->companyFor($customerId, self::PAY);
        if ($companyId === 0) {
            return 0;
        }

        $status = (int) $this->companies->get($companyId)->getStatus();

        return $this->statuses->canOrder($status) ? $companyId : 0;
    }
}
