<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\Api;

use CommerceMigration\Company\Api\CompanyApiInterface;
use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Api\Data\CompanyRecordInterface;
use CommerceMigration\Company\Api\Data\CompanyRecordSearchResultsInterfaceFactory;
use CommerceMigration\Company\Exception\MembershipException;
use CommerceMigration\Company\Mapper\CompanyRecordMapper;
use CommerceMigration\Company\Model\CompanyFactory;
use CommerceMigration\Company\Model\ResourceModel\Account;
use CommerceMigration\Company\Model\ResourceModel\Lists;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Service\AdministratorService;
use CommerceMigration\Company\Service\StatusService;
use Magento\Framework\Api\SearchCriteriaInterface;

/**
 * Companies for the systems that manage them from outside.
 */
class CompanyApi implements CompanyApiInterface
{
    /** @var CompanyRepositoryInterface */
    private CompanyRepositoryInterface $repository;

    /** @var CompanyFactory */
    private CompanyFactory $factory;

    /** @var CompanyRecordMapper */
    private CompanyRecordMapper $mapper;

    /** @var StatusService */
    private StatusService $statuses;

    /** @var AdministratorService */
    private AdministratorService $administrators;

    /** @var Member */
    private Member $members;

    /** @var Account */
    private Account $accounts;

    /** @var Lists */
    private Lists $lists;

    /** @var CompanyRecordSearchResultsInterfaceFactory */
    private CompanyRecordSearchResultsInterfaceFactory $resultsFactory;

    /**
     * Constructor.
     *
     * @param CompanyRepositoryInterface $repository
     * @param CompanyFactory $factory
     * @param CompanyRecordMapper $mapper
     * @param StatusService $statuses
     * @param AdministratorService $administrators
     * @param Member $members
     * @param Account $accounts
     * @param Lists $lists
     * @param CompanyRecordSearchResultsInterfaceFactory $resultsFactory
     */
    public function __construct(
        CompanyRepositoryInterface $repository,
        CompanyFactory $factory,
        CompanyRecordMapper $mapper,
        StatusService $statuses,
        AdministratorService $administrators,
        Member $members,
        Account $accounts,
        Lists $lists,
        CompanyRecordSearchResultsInterfaceFactory $resultsFactory
    ) {
        $this->repository = $repository;
        $this->factory = $factory;
        $this->mapper = $mapper;
        $this->statuses = $statuses;
        $this->administrators = $administrators;
        $this->members = $members;
        $this->accounts = $accounts;
        $this->lists = $lists;
        $this->resultsFactory = $resultsFactory;
    }

    /**
     * @inheritdoc
     */
    public function get($companyId)
    {
        return $this->mapper->fromRow($this->repository->get((int) $companyId)->getData());
    }

    /**
     * @inheritdoc
     */
    public function getList(SearchCriteriaInterface $searchCriteria)
    {
        [$rows, $total] = $this->lists->find('company', $searchCriteria);
        $results = $this->resultsFactory->create();
        $results->setSearchCriteria($searchCriteria);
        $results->setTotalCount($total);
        $results->setItems(array_map([$this->mapper, 'fromRow'], $rows));

        return $results;
    }

    /**
     * @inheritdoc
     */
    public function save(CompanyRecordInterface $company, $companyId = 0)
    {
        $id = (int) $companyId ?: (int) $company->getId();
        $administrator = (int) $company->getSuperUserId();
        if ($id === 0) {
            if ($administrator === 0) {
                throw new MembershipException(__('Give the company an administrator (super_user_id).'));
            }
        }

        $model = $id === 0 ? $this->factory->create() : $this->repository->get($id);
        $columns = $this->mapper->toColumns($company);
        $status = $company->getStatus();
        if ($status !== null) {
            if ($model->getStatus() !== (int) $status) {
                $columns = array_replace($columns, $this->statuses->values((int) $status));
            }
        }

        $model->addData($columns);
        $this->repository->save($model);
        $id = (int) $model->getId();
        if ($administrator !== 0) {
            $this->administrators->assign($id, $administrator);
        }

        $groupId = $this->repository->get($id)->getCustomerGroupId();
        if ($groupId !== null) {
            $this->members->applyCustomerGroup($id, (int) $groupId);
        }

        return $this->get($id);
    }

    /**
     * @inheritdoc
     */
    public function delete($companyId)
    {
        $this->repository->get((int) $companyId);

        return $this->accounts->deleteCompanies([(int) $companyId]) > 0;
    }
}
