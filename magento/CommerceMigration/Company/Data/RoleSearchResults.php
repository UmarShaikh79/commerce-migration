<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Data;

use CommerceMigration\Company\Api\Data\RoleSearchResultsInterface;
use Magento\Framework\Api\SearchResults;

/**
 * A page of results.
 */
class RoleSearchResults extends SearchResults implements RoleSearchResultsInterface
{
}
