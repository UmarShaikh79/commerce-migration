<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * A shared catalog cannot be saved.
 */
class CatalogException extends LocalizedException
{
}
