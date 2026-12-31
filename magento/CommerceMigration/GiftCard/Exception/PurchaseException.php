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
 * A gift card cannot be bought as filled in.
 */
class PurchaseException extends LocalizedException
{
}
