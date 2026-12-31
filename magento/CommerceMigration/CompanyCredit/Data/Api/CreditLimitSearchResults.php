<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Data\Api;

use CommerceMigration\CompanyCredit\Api\Data\CreditLimitSearchResultsInterface;
use Magento\Framework\Api\SearchResults;

/**
 * Search results.
 */
class CreditLimitSearchResults extends SearchResults implements CreditLimitSearchResultsInterface
{
}
