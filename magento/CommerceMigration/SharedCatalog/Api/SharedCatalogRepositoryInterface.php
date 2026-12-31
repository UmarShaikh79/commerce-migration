<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Api;

/**
 * Reads and writes shared catalogs.
 */
interface SharedCatalogRepositoryInterface
{
    /**
     * Save the shared catalog repository interface.
     *
     * @param \CommerceMigration\SharedCatalog\Api\Data\SharedCatalogInterface $sharedCatalog
     * @return int
     */
    public function save(\CommerceMigration\SharedCatalog\Api\Data\SharedCatalogInterface $sharedCatalog);

    /**
     * Get the shared catalog repository interface.
     *
     * @param int $sharedCatalogId
     * @return \CommerceMigration\SharedCatalog\Api\Data\SharedCatalogInterface
     */
    public function get($sharedCatalogId);

    /**
     * Get list.
     *
     * @param \Magento\Framework\Api\SearchCriteriaInterface $searchCriteria
     * @return \CommerceMigration\SharedCatalog\Api\Data\SharedCatalogSearchResultsInterface
     */
    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria);

    /**
     * Delete by id.
     *
     * @param int $sharedCatalogId
     * @return bool
     */
    public function deleteById($sharedCatalogId);
}
