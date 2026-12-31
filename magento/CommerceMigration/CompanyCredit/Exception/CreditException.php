<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * A purchase or change that the company credit does not allow.
 */
class CreditException extends LocalizedException
{
}
