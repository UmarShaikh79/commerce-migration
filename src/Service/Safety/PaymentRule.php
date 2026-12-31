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
 * settings.safety.payment: only methods that charge nobody stay on.
 */
class PaymentRule extends AbstractSafetyRule
{
    /** @var string[] */
    private array $offlineMethods;

    /**
     * @param string[] $offlineMethods
     */
    public function __construct(array $offlineMethods)
    {
        $this->offlineMethods = $offlineMethods;
    }

    public function changes(array $entries, SafetyContext $context): array
    {
        $changes = [];
        foreach (array_diff($context->getPaymentCodes() ?? [], $this->offlineMethods) as $code) {
            array_push($changes, ...$this->force($entries, 'payment/' . $code . '/active', '0'));
        }

        return $changes;
    }
}
