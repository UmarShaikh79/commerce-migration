<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Data\Api;

use CommerceMigration\CompanyCredit\Api\Data\HistorySearchResultsInterface;
use Magento\Framework\Api\SearchResults;

/**
 * Search results.
 */
class HistorySearchResults extends SearchResults implements HistorySearchResultsInterface
{
}
