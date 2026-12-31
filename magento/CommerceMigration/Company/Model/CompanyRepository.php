<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Api\Data\CompanyInterface;
use CommerceMigration\Company\Model\CompanyFactory;
use CommerceMigration\Company\Model\ResourceModel\Company as CompanyResource;
use CommerceMigration\Company\Model\ResourceModel\Member as MemberResource;
use CommerceMigration\Company\Validator\CompanyValidator;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Companies are loaded one at a time; lists belong to grids and search.
 */
class CompanyRepository implements CompanyRepositoryInterface
{
    /** @var \CommerceMigration\Company\Model\ResourceModel\Company */
    private CompanyResource $resource;

    /** @var \CommerceMigration\Company\Model\CompanyFactory */
    private CompanyFactory $factory;

    /** @var \CommerceMigration\Company\Model\ResourceModel\Member */
    private MemberResource $memberResource;

    /** @var \CommerceMigration\Company\Validator\CompanyValidator */
    private CompanyValidator $validator;

    /**
     * Constructor.
     *
     * @param CompanyResource $resource
     * @param CompanyFactory $factory
     * @param MemberResource $memberResource
     * @param CompanyValidator $validator
     */
    public function __construct(
        CompanyResource $resource,
        CompanyFactory $factory,
        MemberResource $memberResource,
        CompanyValidator $validator
    ) {
        $this->resource = $resource;
        $this->factory = $factory;
        $this->memberResource = $memberResource;
        $this->validator = $validator;
    }

    /**
     * @inheritdoc
     */
    public function get(int $companyId): CompanyInterface
    {
        $company = $this->factory->create();
        $this->resource->load($company, $companyId);
        if (!$company->getId()) {
            throw NoSuchEntityException::singleField('entity_id', $companyId);
        }

        return $company;
    }

    /**
     * @inheritdoc
     */
    public function getByCustomerId(int $customerId): CompanyInterface
    {
        $member = $this->memberResource->find($customerId);
        if ($member === null) {
            throw NoSuchEntityException::singleField('customer_id', $customerId);
        }

        return $this->get((int) $member['company_id']);
    }

    /**
     * @inheritdoc
     */
    public function save(CompanyInterface $company): CompanyInterface
    {
        $errors = $this->validator->validate($company);
        if ($errors !== []) {
            throw new CouldNotSaveException(__(implode(' ', $errors)));
        }

        try {
            $this->resource->save($company);
        } catch (\Exception $exception) {
            throw new CouldNotSaveException(__('The company could not be saved.'), $exception);
        }

        return $company;
    }
}
