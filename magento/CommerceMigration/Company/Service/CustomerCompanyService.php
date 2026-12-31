<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Model\ResourceModel\Member as MemberResource;

/**
 * The company chosen on the customer's admin page.
 */
class CustomerCompanyService
{
    /** @var \CommerceMigration\Company\Model\ResourceModel\Member */
    private MemberResource $memberResource;

    /** @var \CommerceMigration\Company\Service\MemberService */
    private MemberService $memberService;

    /** @var \CommerceMigration\Company\Api\CompanyRepositoryInterface */
    private CompanyRepositoryInterface $repository;

    /**
     * Constructor.
     *
     * @param MemberResource $memberResource
     * @param MemberService $memberService
     * @param CompanyRepositoryInterface $repository
     */
    public function __construct(
        MemberResource $memberResource,
        MemberService $memberService,
        CompanyRepositoryInterface $repository
    ) {
        $this->memberResource = $memberResource;
        $this->memberService = $memberService;
        $this->repository = $repository;
    }

    /**
     * Moves the customer to the chosen company; zero takes them out of any.
     *
     * @param int $customerId
     * @param int $companyId
     * @return void
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function change(int $customerId, int $companyId): void
    {
        $member = $this->memberResource->find($customerId);
        $current = $member === null ? 0 : (int) $member['company_id'];
        if ($current === $companyId) {
            return;
        }

        if ($current !== 0) {
            $this->memberService->remove($customerId);
        }

        if ($companyId === 0) {
            return;
        }

        $this->memberService->add($customerId, $companyId);
        $groupId = $this->repository->get($companyId)->getCustomerGroupId();
        if ($groupId !== null) {
            $this->memberResource->setCustomerGroup($customerId, $groupId);
        }
    }
}
