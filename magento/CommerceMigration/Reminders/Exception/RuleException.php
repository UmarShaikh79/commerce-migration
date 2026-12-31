<?php
/**
 * @package CommerceMigration_Reminders
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Reminders\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * A reminder rule that cannot be saved.
 */
class RuleException extends LocalizedException
{
}
