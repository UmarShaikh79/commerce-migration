<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Data;

use CommerceMigration\Company\Api\Data\TeamSearchResultsInterface;
use Magento\Framework\Api\SearchResults;

/**
 * A page of results.
 */
class TeamSearchResults extends SearchResults implements TeamSearchResultsInterface
{
}
