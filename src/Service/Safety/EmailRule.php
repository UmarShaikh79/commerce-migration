<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Safety;

use CommerceMigration\Data\Safety\SafetyContext;

/**
 * settings.safety.email: no mail leaves the copy.
 */
class EmailRule extends AbstractSafetyRule
{
    public function changes(array $entries, SafetyContext $context): array
    {
        return $this->force($entries, 'system/smtp/disable', '1');
    }
}
