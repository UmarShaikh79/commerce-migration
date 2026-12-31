<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * A requisition list or one of its items cannot be used. The message is for the customer.
 */
class ListException extends LocalizedException
{
}
