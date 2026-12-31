<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Service;

use CommerceMigration\ScheduledContent\Data\Field;
use CommerceMigration\ScheduledContent\Exception\ChangeException;

/**
 * Refuses a value when it is entered, not when the update runs.
 */
class ValueCheck
{
    /**
     * Checks a value against what the field takes.
     *
     * @param Field $field
     * @param string $value
     * @param int $storeId An empty value in a store view means its default.
     * @return void
     * @throws ChangeException
     */
    public function assertFits(Field $field, string $value, int $storeId): void
    {
        if ($value === '') {
            $this->assertMayBeEmpty($field, $storeId);

            return;
        }

        if ($field->input === 'number') {
            if (!is_numeric($value)) {
                throw new ChangeException(__('%1 takes a number.', $field->label));
            }
        }

        if ($field->input === 'date') {
            if (strtotime($value) === false) {
                throw new ChangeException(__('%1 takes a date.', $field->label));
            }
        }

        if ($field->input !== 'select') {
            return;
        }

        if (in_array($value, array_column($field->options, 'value'), true)) {
            return;
        }

        throw new ChangeException(__('Choose one of the options of %1.', $field->label));
    }

    /**
     * A field that needs a value cannot be emptied for all store views.
     *
     * @param Field $field
     * @param int $storeId
     * @return void
     * @throws ChangeException
     */
    private function assertMayBeEmpty(Field $field, int $storeId): void
    {
        if (!$field->required) {
            return;
        }

        if ($storeId !== 0) {
            return;
        }

        throw new ChangeException(__('%1 needs a value.', $field->label));
    }
}
