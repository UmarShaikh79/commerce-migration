<?php
/**
 * @package CommerceMigration_CategoryRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryRules\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * A rule that cannot be read or applied.
 */
class RuleException extends LocalizedException
{
}
