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
 * Gives a company its administrator, who is the root of its structure.
 */
class AdministratorService
{
    /** @var \CommerceMigration\Company\Api\CompanyRepositoryInterface */
    private CompanyRepositoryInterface $repository;

    /** @var \CommerceMigration\Company\Model\ResourceModel\Member */
    private MemberResource $memberResource;

    /** @var \CommerceMigration\Company\Model\ResourceModel\Structure */
    private StructureResource $structureResource;

    /**
     * Constructor.
     *
     * @param CompanyRepositoryInterface $repository
     * @param MemberResource $memberResource
     * @param StructureResource $structureResource
     */
    public function __construct(
        CompanyRepositoryInterface $repository,
        MemberResource $memberResource,
        StructureResource $structureResource
    ) {
        $this->repository = $repository;
        $this->memberResource = $memberResource;
        $this->structureResource = $structureResource;
    }

    /**
     * Assign.
     *
     * @param int $companyId
     * @param int $customerId
     * @return void
     * @throws MembershipException
     */
    public function assign(int $companyId, int $customerId): void
    {
        $company = $this->repository->get($companyId);
        $member = $this->memberResource->find($customerId);
        if ($member !== null) {
            if ((int) $member['company_id'] !== $companyId) {
                throw new MembershipException(__('The user already belongs to a company.'));
            }
        }

        $current = (int) $company->getAdministratorId();
        $root = $current === 0 ? null : $this->structureResource->findByCustomer($current);
        if ($current === $customerId) {
            if ($root !== null) {
                return;
            }
        }

        if ($member === null) {
            $this->memberResource->insert($customerId, $companyId, '');
        }

        $this->placeAtRoot($customerId, $current, $root);
        $company->setAdministratorId($customerId);
        $this->repository->save($company);
    }

    /**
     * The former administrator takes the new one's place, or goes directly below.
     *
     * @param int $customerId
     * @param int $former
     * @param array|null $root
     * @return void
     */
    private function placeAtRoot(int $customerId, int $former, ?array $root): void
    {
        $node = $this->structureResource->findByCustomer($customerId);
        if ($root === null) {
            if ($node !== null) {
                return;
            }
        }

        if ($root === null) {
            $this->structureResource->insert($this->node($customerId, 0, 0), '');

            return;
        }

        $this->structureResource->setCustomer((int) $root['structure_id'], $customerId);
        if ($node !== null) {
            $this->structureResource->setCustomer((int) $node['structure_id'], $former);

            return;
        }

        $child = $this->node($former, (int) $root['structure_id'], (int) $root['level'] + 1);
        $this->structureResource->insert($child, (string) $root['path']);
    }

    /**
     * A customer node of the structure.
     *
     * @param int $customerId
     * @param int $parentId
     * @param int $level
     * @return array<string, int>
     */
    private function node(int $customerId, int $parentId, int $level): array
    {
        return ['parent_id' => $parentId, 'entity_id' => $customerId, 'entity_type' => 0, 'level' => $level];
    }
}
