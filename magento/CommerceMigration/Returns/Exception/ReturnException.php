<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * A return that cannot be made or changed.
 */
class ReturnException extends LocalizedException
{
}
