<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * No gift card code could be given out.
 */
class CodePoolException extends LocalizedException
{
}
