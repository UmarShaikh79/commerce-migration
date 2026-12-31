<?php
/**
 * @package CommerceMigration_Invitations
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Invitations\Exception;

use Magento\Framework\Exception\LocalizedException;

/**
 * An invitation that cannot be sent or used.
 */
class InvitationException extends LocalizedException
{
}
