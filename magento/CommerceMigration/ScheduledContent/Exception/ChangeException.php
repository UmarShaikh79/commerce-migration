<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * A change that cannot be scheduled or applied.
 */
class ChangeException extends LocalizedException
{
}
