<?php
/**
 * @package CommerceMigration_ScheduledJobs
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledJobs\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * A job that cannot be saved or run.
 */
class JobException extends LocalizedException
{
}
