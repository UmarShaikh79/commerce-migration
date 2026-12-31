<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Exception\MembershipException;
use CommerceMigration\Company\Model\ResourceModel\Member as MemberResource;
use CommerceMigration\Company\Model\ResourceModel\Structure as StructureResource;

/**
 * Users joining and leaving a company.
 */
class MemberService
{
    /** @var \CommerceMigration\Company\Model\ResourceModel\Member */
    private MemberResource $memberResource;

    /** @var \CommerceMigration\Company\Api\CompanyRepositoryInterface */
    private CompanyRepositoryInterface $repository;

    /** @var \CommerceMigration\Company\Model\ResourceModel\Structure */
    private StructureResource $structureResource;

    /** @var \CommerceMigration\Company\Service\StructureService */
    private StructureService $structureService;

    /**
     * Constructor.
     *
     * @param MemberResource $memberResource
     * @param CompanyRepositoryInterface $repository
     * @param StructureResource $structureResource
     * @param StructureService $structureService
     */
    public function __construct(
        MemberResource $memberResource,
        CompanyRepositoryInterface $repository,
        StructureResource $structureResource,
        StructureService $structureService
    ) {
        $this->memberResource = $memberResource;
        $this->repository = $repository;
        $this->structureResource = $structureResource;
        $this->structureService = $structureService;
    }

    /**
     * Add.
     *
     * @param int $customerId
     * @param int $companyId
     * @param string $jobTitle
     * @return void
     * @throws MembershipException
     */
    public function add(int $customerId, int $companyId, string $jobTitle = ''): void
    {
        if ($this->memberResource->find($customerId) !== null) {
            throw new MembershipException(__('The user already belongs to a company.'));
        }

        $company = $this->repository->get($companyId);
        $root = $this->structureResource->findByCustomer((int) $company->getAdministratorId());
        if ($root === null) {
            throw new MembershipException(__('Give the company an administrator first.'));
        }

        $this->memberResource->insert($customerId, $companyId, $jobTitle);
        $this->structureService->addCustomer($customerId, (int) $root['structure_id']);
        // Every user of a company is in the company's customer group.
        if ($company->getCustomerGroupId() !== null) {
            $this->memberResource->setCustomerGroup($customerId, (int) $company->getCustomerGroupId());
        }
    }

    /**
     * Remove.
     *
     * @param int $customerId
     * @return void
     * @throws MembershipException
     */
    public function remove(int $customerId): void
    {
        $member = $this->memberResource->find($customerId);
        if ($member === null) {
            throw new MembershipException(__('The user belongs to no company.'));
        }

        $company = $this->repository->get((int) $member['company_id']);
        if ($company->getAdministratorId() === $customerId) {
            throw new MembershipException(__('Choose another administrator before removing this one.'));
        }

        $node = $this->structureResource->findByCustomer($customerId);
        if ($node !== null) {
            $this->structureService->remove((int) $node['structure_id']);
        }

        $this->memberResource->delete($customerId);
    }
}
