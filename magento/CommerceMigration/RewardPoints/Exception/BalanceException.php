<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * A balance change that must not happen: not enough credit, or an amount that is not allowed.
 */
class BalanceException extends LocalizedException
{
}
