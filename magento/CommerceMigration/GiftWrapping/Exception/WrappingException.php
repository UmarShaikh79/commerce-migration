<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * A wrapping that cannot be saved or chosen.
 */
class WrappingException extends LocalizedException
{
}
