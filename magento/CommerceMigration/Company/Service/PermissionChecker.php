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
use CommerceMigration\Company\Model\Config;
use CommerceMigration\Company\Model\ResourceModel\Member as MemberResource;
use CommerceMigration\Company\Model\ResourceModel\Permission as PermissionResource;
use CommerceMigration\Company\Model\ResourcePool;
use CommerceMigration\Company\Model\StatusPool;

/**
 * Refuses unless the member is active, the company may log in and a role of theirs allows the resource.
 */
class PermissionChecker implements PermissionCheckerInterface
{
    /** @var \CommerceMigration\Company\Model\Config */
    private Config $config;

    /** @var \CommerceMigration\Company\Model\ResourceModel\Member */
    private MemberResource $memberResource;

    /** @var \CommerceMigration\Company\Api\CompanyRepositoryInterface */
    private CompanyRepositoryInterface $repository;

    /** @var \CommerceMigration\Company\Model\StatusPool */
    private StatusPool $statusPool;

    /** @var \CommerceMigration\Company\Model\ResourcePool */
    private ResourcePool $resourcePool;

    /** @var \CommerceMigration\Company\Model\ResourceModel\Permission */
    private PermissionResource $permissionResource;

    /**
     * Constructor.
     *
     * @param MemberResource $memberResource
     * @param CompanyRepositoryInterface $repository
     * @param StatusPool $statusPool
     * @param ResourcePool $resourcePool
     * @param PermissionResource $permissionResource
     * @param Config $config
     */
    public function __construct(
        MemberResource $memberResource,
        CompanyRepositoryInterface $repository,
        StatusPool $statusPool,
        ResourcePool $resourcePool,
        PermissionResource $permissionResource,
        Config $config
    ) {
        $this->memberResource = $memberResource;
        $this->repository = $repository;
        $this->statusPool = $statusPool;
        $this->resourcePool = $resourcePool;
        $this->permissionResource = $permissionResource;
        $this->config = $config;
    }

    /**
     * @inheritdoc
     */
    public function isAllowed(int $customerId, string $resourceId): bool
    {
        if (!$this->config->isActive()) {
            return false;
        }

        if (!$this->resourcePool->has($resourceId)) {
            return false;
        }

        $member = $this->memberResource->find($customerId);
        if ($member === null) {
            return false;
        }

        if ((int) $member['status'] !== 1) {
            return false;
        }

        $company = $this->repository->get((int) $member['company_id']);
        if (!$this->statusPool->canLogin((int) $company->getStatus())) {
            return false;
        }

        if ($company->getAdministratorId() === $customerId) {
            return true;
        }

        $companyId = (int) $member['company_id'];

        return $this->permissionResource->isAllowed($this->roleIds($customerId, $companyId), $resourceId);
    }

    /**
     * The user's roles, or the fallback role when none was given.
     *
     * @param int $customerId
     * @param int $companyId
     * @return int[]
     */
    private function roleIds(int $customerId, int $companyId): array
    {
        $roleIds = $this->permissionResource->getRoleIds($customerId, $companyId);
        $fallbackRole = $this->config->getFallbackRole();
        if ($roleIds !== []) {
            return $roleIds;
        }

        if ($fallbackRole === '') {
            return $roleIds;
        }

        return $this->permissionResource->getRoleIdsByName($companyId, $fallbackRole);
    }
}
