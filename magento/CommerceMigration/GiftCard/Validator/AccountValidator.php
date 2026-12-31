<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Validator;

use CommerceMigration\GiftCard\Data\AccountInput;

/**
 * Checks what an administrator entered.
 */
class AccountValidator
{
    /**
     * Validate.
     *
     * @param AccountInput $input
     * @return string[] What is wrong.
     */
    public function validate(AccountInput $input): array
    {
        $errors = [];
        if ($input->getWebsiteId() <= 0) {
            $errors[] = (string) __('Choose a website.');
        }

        // A missing balance is as wrong as a negative one.
        if (($input->getBalance() ?? -1) < 0) {
            $errors[] = (string) __('Enter a balance of zero or more.');
        }

        $expires = $input->getDateExpires();
        if ($expires !== null) {
            if (!$this->isDate($expires)) {
                $errors[] = (string) __('Enter the expiry date as year-month-day.');
            }
        }

        return $errors;
    }

    /**
     * Is date.
     *
     * @param string $value
     * @return bool
     */
    private function isDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
