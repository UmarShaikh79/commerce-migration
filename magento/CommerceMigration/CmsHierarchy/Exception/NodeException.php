<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * A node that cannot be saved or removed.
 */
class NodeException extends LocalizedException
{
}
