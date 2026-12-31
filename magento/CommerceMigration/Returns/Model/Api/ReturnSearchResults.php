<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\Api;

use CommerceMigration\Returns\Api\Data\ReturnSearchResultsInterface;
use Magento\Framework\Api\SearchResults;

/**
 * A page of returns.
 */
class ReturnSearchResults extends SearchResults implements ReturnSearchResultsInterface
{
}
