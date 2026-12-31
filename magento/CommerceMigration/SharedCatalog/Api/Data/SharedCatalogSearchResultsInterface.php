<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Api\Data;

/**
 * Catalogs a search found.
 */
interface SharedCatalogSearchResultsInterface extends \Magento\Framework\Api\SearchResultsInterface
{
    /**
     * Get items.
     *
     * @return \CommerceMigration\SharedCatalog\Api\Data\SharedCatalogInterface[]
     */
    public function getItems();

    /**
     * Set items.
     *
     * @param \CommerceMigration\SharedCatalog\Api\Data\SharedCatalogInterface[] $items
     * @return $this
     */
    public function setItems(array $items);
}
