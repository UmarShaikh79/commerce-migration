<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Validator;

use CommerceMigration\RequisitionList\Exception\ListException;

/**
 * Checks what a customer typed, within the lengths of the columns.
 */
class ListValidator
{
    /**
     * Check a list's name and description.
     *
     * @param string $name
     * @param string $description
     * @return void
     * @throws ListException
     */
    public function validate(string $name, string $description): void
    {
        if ($name === '') {
            throw new ListException(__('Enter a name for the list.'));
        }

        if (mb_strlen($name) > 40) {
            throw new ListException(__('The name can have at most 40 characters.'));
        }

        if (mb_strlen($description) > 255) {
            throw new ListException(__('The description can have at most 255 characters.'));
        }
    }

    /**
     * Check a quantity.
     *
     * @param float $qty
     * @return void
     * @throws ListException
     */
    public function validateQty(float $qty): void
    {
        if ($qty <= 0) {
            throw new ListException(__('Enter a quantity above zero.'));
        }

        if ($qty > 99999999) {
            throw new ListException(__('Enter a quantity above zero.'));
        }
    }
}
