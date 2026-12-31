<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * A customer cannot join, leave or lead a company as asked.
 */
class MembershipException extends LocalizedException
{
}
