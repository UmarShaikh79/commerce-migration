<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Api\Data\CompanyInterface;
use CommerceMigration\Company\Data\CompanyInput;
use CommerceMigration\Company\Exception\MembershipException;
use CommerceMigration\Company\Model\CompanyFactory;
use CommerceMigration\Company\Model\ResourceModel\CustomerAccount;
use CommerceMigration\Company\Model\ResourceModel\Member as MemberResource;
use Magento\Framework\App\ResourceConnection;

/**
 * Saves a company from the admin form, with its administrator, or nothing at all.
 */
class CompanySaveService
{
    /** @var \CommerceMigration\Company\Api\CompanyRepositoryInterface */
    private CompanyRepositoryInterface $repository;

    /** @var \CommerceMigration\Company\Model\CompanyFactory */
    private CompanyFactory $companyFactory;

    /** @var \CommerceMigration\Company\Service\StatusService */
    private StatusService $statusService;

    /** @var \CommerceMigration\Company\Service\AdministratorService */
    private AdministratorService $administratorService;

    /** @var \CommerceMigration\Company\Model\ResourceModel\Member */
    private MemberResource $memberResource;

    /** @var \CommerceMigration\Company\Model\ResourceModel\CustomerAccount */
    private CustomerAccount $customerAccount;

    /** @var \Magento\Framework\App\ResourceConnection */
    private ResourceConnection $resourceConnection;

    /**
     * Constructor.
     *
     * @param CompanyRepositoryInterface $repository
     * @param CompanyFactory $companyFactory
     * @param StatusService $statusService
     * @param AdministratorService $administratorService
     * @param MemberResource $memberResource
     * @param CustomerAccount $customerAccount
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(
        CompanyRepositoryInterface $repository,
        CompanyFactory $companyFactory,
        StatusService $statusService,
        AdministratorService $administratorService,
        MemberResource $memberResource,
        CustomerAccount $customerAccount,
        ResourceConnection $resourceConnection
    ) {
        $this->repository = $repository;
        $this->companyFactory = $companyFactory;
        $this->statusService = $statusService;
        $this->administratorService = $administratorService;
        $this->memberResource = $memberResource;
        $this->customerAccount = $customerAccount;
        $this->resourceConnection = $resourceConnection;
    }

    /**
     * Save.
     *
     * @param CompanyInput $input
     * @return int The company's id.
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function save(CompanyInput $input): int
    {
        $customerId = $this->administrator($input);
        $before = $input->getCompanyId() === 0 ? null : $this->repository->get($input->getCompanyId());
        $formerGroup = $before === null ? null : $before->getCustomerGroupId();
        $formerAdministrator = $before === null ? 0 : (int) $before->getAdministratorId();
        $company = $this->company($input);
        if ($customerId === 0) {
            if (!$company->getAdministratorId()) {
                throw new MembershipException(__('Give the company an administrator.'));
            }
        }

        $connection = $this->resourceConnection->getConnection();
        $connection->beginTransaction();
        try {
            $this->repository->save($company);
            $companyId = (int) $company->getId();
            if ($customerId !== 0) {
                $this->administratorService->assign($companyId, $customerId);
            }

            $joined = $customerId === $formerAdministrator ? 0 : $customerId;
            $this->applyGroup($companyId, $company->getCustomerGroupId(), $formerGroup, $joined);

            $connection->commit();
        } catch (\Exception $exception) {
            $connection->rollBack();
            throw $exception;
        }

        return $companyId;
    }

    /**
     * A new group goes to every user, else only to one who joined.
     *
     * Saving a company must not move users whose group already differs.
     *
     * @param int $companyId
     * @param int|null $groupId
     * @param int|null $formerGroup
     * @param int $joined Zero when nobody joined.
     * @return void
     */
    private function applyGroup(int $companyId, ?int $groupId, ?int $formerGroup, int $joined): void
    {
        if ($groupId === null) {
            return;
        }

        if ($groupId !== $formerGroup) {
            $this->memberResource->applyCustomerGroup($companyId, $groupId);

            return;
        }

        if ($joined !== 0) {
            $this->memberResource->setCustomerGroup($joined, $groupId);
        }
    }

    /**
     * The customer named on the form, or zero when none was.
     *
     * @param CompanyInput $input
     * @return int
     * @throws MembershipException
     */
    private function administrator(CompanyInput $input): int
    {
        if ($input->getAdministratorEmail() === '') {
            return 0;
        }

        $customerId = $this->customerAccount->findId($input->getAdministratorEmail(), $input->getWebsiteId());
        if ($customerId === 0) {
            throw new MembershipException(__('No customer has this email on that website. Create the customer first.'));
        }

        return $customerId;
    }

    /**
     * The stored company, or a new one, with the form's values applied.
     *
     * @param CompanyInput $input
     * @return CompanyInterface
     */
    private function company(CompanyInput $input): CompanyInterface
    {
        $company = $input->getCompanyId() === 0
            ? $this->companyFactory->create()
            : $this->repository->get($input->getCompanyId());
        $fields = $input->getFields();
        $status = (int) ($fields['status'] ?? $company->getStatus());
        if ($company->getStatus() !== $status) {
            $fields = array_replace($fields, $this->statusService->values($status));
        }

        $company->addData($fields);

        return $company;
    }
}
