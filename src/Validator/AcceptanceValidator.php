<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Validator;

use CommerceMigration\Exception\VerifyException;

/**
 * An accepted blocker must say who accepted it and why.
 */
class AcceptanceValidator
{
    /**
     * @param array<string, mixed> $accepted Component id => entry.
     * @param string[] $known Component ids.
     * @return void
     * @throws VerifyException
     */
    public function validate(array $accepted, array $known): void
    {
        foreach ($accepted as $id => $entry) {
            if (!in_array($id, $known, true)) {
                throw new VerifyException('Accepted component is not in the list: ' . $id);
            }

            if (!is_array($entry) || trim((string) ($entry['by'] ?? '')) === '') {
                throw new VerifyException('Say who accepted ' . $id . ' (by).');
            }

            if (trim((string) ($entry['reason'] ?? '')) === '') {
                throw new VerifyException('Say why ' . $id . ' was accepted (reason).');
            }
        }
    }
}
