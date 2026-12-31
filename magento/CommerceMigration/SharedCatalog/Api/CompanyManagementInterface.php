<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Api;

/**
 * The companies of a catalog.
 */
interface CompanyManagementInterface
{
    /**
     * The company ids as a JSON list.
     *
     * @param int $sharedCatalogId
     * @return string
     */
    public function getCompanies($sharedCatalogId);

    /**
     * Assign companies.
     *
     * @param int $sharedCatalogId
     * @param \CommerceMigration\Company\Api\Data\CompanyRecordInterface[] $companies
     * @return bool
     */
    public function assignCompanies($sharedCatalogId, array $companies);

    /**
     * Unassign companies.
     *
     * @param int $sharedCatalogId
     * @param \CommerceMigration\Company\Api\Data\CompanyRecordInterface[] $companies
     * @return bool
     */
    public function unassignCompanies($sharedCatalogId, array $companies);
}
