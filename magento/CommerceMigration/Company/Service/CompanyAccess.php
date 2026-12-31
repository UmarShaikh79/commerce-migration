<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use CommerceMigration\Company\Model\ResourceModel\Member as MemberResource;
use Magento\Framework\Exception\AuthorizationException;

/**
 * The guard every account action calls: a user touches their own company only.
 */
class CompanyAccess
{
    /** @var \CommerceMigration\Company\Model\ResourceModel\Member */
    private MemberResource $memberResource;

    /**
     * Constructor.
     *
     * @param MemberResource $memberResource
     */
    public function __construct(
        MemberResource $memberResource
    ) {
        $this->memberResource = $memberResource;
    }

    /**
     * Assert member.
     *
     * @param int $customerId
     * @param int $companyId
     * @return void
     * @throws AuthorizationException
     */
    public function assertMember(int $customerId, int $companyId): void
    {
        $member = $this->memberResource->find($customerId);
        if ($member !== null) {
            if ((int) $member['company_id'] === $companyId) {
                return;
            }
        }

        throw new AuthorizationException(__('You do not have access to this company.'));
    }
}
