<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * An attribute that cannot be saved or removed.
 */
class AttributeException extends LocalizedException
{
}
