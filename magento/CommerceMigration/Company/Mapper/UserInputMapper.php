<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Mapper;

use CommerceMigration\Company\Data\UserInput;

/**
 * Reads the posted user form.
 */
class UserInputMapper
{
    /**
     * Map the user input mapper.
     *
     * @param array $post
     * @return UserInput
     */
    public function map(array $post): UserInput
    {
        $text = fn (string $name): string => is_scalar($post[$name] ?? null) ? trim((string) $post[$name]) : '';

        return new UserInput(
            $text('email'),
            $text('firstname'),
            $text('lastname'),
            $text('job_title'),
            $text('telephone'),
            (int) $text('role_id'),
            !isset($post['active']) || $text('active') !== '0',
            (int) $text('target_id')
        );
    }
}
