<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * An event that cannot be saved, or a product that cannot be bought yet or any more.
 */
class EventException extends LocalizedException
{
}
