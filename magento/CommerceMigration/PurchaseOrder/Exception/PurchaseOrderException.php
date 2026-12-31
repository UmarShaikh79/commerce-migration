<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * A purchase order step is not possible.
 */
class PurchaseOrderException extends LocalizedException
{
}
