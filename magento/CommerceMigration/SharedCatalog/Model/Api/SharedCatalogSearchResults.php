<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Model\Api;

use CommerceMigration\SharedCatalog\Api\Data\SharedCatalogSearchResultsInterface;
use Magento\Framework\Api\SearchResults;

/**
 * Catalogs a search found.
 */
class SharedCatalogSearchResults extends SearchResults implements SharedCatalogSearchResultsInterface
{
}
