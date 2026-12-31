<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * A registry that cannot be found or changed.
 */
class RegistryException extends LocalizedException
{
}
