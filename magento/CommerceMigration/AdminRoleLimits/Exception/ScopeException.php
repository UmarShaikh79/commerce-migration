<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * A limited admin tried to change something outside their websites.
 */
class ScopeException extends LocalizedException
{
}
