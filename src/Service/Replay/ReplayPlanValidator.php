<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Replay;

use CommerceMigration\Exception\VerifyException;

/**
 * A replay plan names every step, so a rehearsal cannot skip one.
 */
class ReplayPlanValidator
{
    public const STEPS = ['copy', 'convert', 'upgrade', 'components', 'verify-store'];

    /**
     * @param array<string, mixed> $steps Step name => its options.
     * @return void
     * @throws VerifyException
     */
    public function validate(array $steps): void
    {
        foreach (self::STEPS as $step) {
            if (!is_array($steps[$step] ?? null)) {
                throw new VerifyException('The plan has no options for the step ' . $step);
            }

            if (isset($steps[$step]['status']) || isset($steps[$step]['report-only']) || isset($steps[$step]['for-cutover'])) {
                throw new VerifyException('A rehearsal may not set status, report-only or for-cutover: ' . $step);
            }
        }
    }
}
