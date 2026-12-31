<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Model\Api;

use CommerceMigration\CompanyCredit\Api\CreditLimitManagementInterface;
use CommerceMigration\CompanyCredit\Mapper\ApiMapper;
use CommerceMigration\CompanyCredit\Model\ResourceModel\Credit;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The account of one company.
 */
class CreditLimitManagement implements CreditLimitManagementInterface
{
    /** @var Credit */
    private Credit $resource;

    /** @var ApiMapper */
    private ApiMapper $mapper;

    /**
     * Constructor.
     *
     * @param Credit $resource
     * @param ApiMapper $mapper
     */
    public function __construct(
        Credit $resource,
        ApiMapper $mapper
    ) {
        $this->resource = $resource;
        $this->mapper = $mapper;
    }

    /**
     * @inheritdoc
     */
    public function getCreditByCompanyId($companyId)
    {
        $row = $this->resource->find((int) $companyId);
        if ($row === []) {
            throw new NoSuchEntityException(__('The company credit does not exist.'));
        }

        return $this->mapper->limit($row);
    }
}
