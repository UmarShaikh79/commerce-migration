<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * A quote step is not possible.
 */
class QuoteException extends LocalizedException
{
}
