<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * A wish list change that is not allowed; the message is for the shopper.
 */
class WishlistException extends LocalizedException
{
}
