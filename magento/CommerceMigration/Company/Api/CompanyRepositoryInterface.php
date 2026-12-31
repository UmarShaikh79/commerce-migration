<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Api;

use CommerceMigration\Company\Api\Data\CompanyInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Loads and saves companies.
 */
interface CompanyRepositoryInterface
{
    /**
     * Get.
     *
     * @param int $companyId
     * @return \CommerceMigration\Company\Api\Data\CompanyInterface
     * @throws NoSuchEntityException
     */
    public function get(int $companyId): CompanyInterface;

    /**
     * Get by customer id.
     *
     * @param int $customerId
     * @return \CommerceMigration\Company\Api\Data\CompanyInterface
     * @throws NoSuchEntityException When the customer is in no company.
     */
    public function getByCustomerId(int $customerId): CompanyInterface;

    /**
     * Save.
     *
     * @param \CommerceMigration\Company\Api\Data\CompanyInterface $company
     * @return \CommerceMigration\Company\Api\Data\CompanyInterface
     * @throws CouldNotSaveException
     */
    public function save(CompanyInterface $company): CompanyInterface;
}
