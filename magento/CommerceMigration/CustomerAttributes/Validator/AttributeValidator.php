<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Validator;

use CommerceMigration\CustomerAttributes\Data\AttributeInput;
use CommerceMigration\CustomerAttributes\Exception\AttributeException;
use CommerceMigration\CustomerAttributes\Model\AttributeTypes;

/**
 * Rejects an attribute that would break forms.
 */
class AttributeValidator
{
    /**
     * Validate.
     *
     * @param AttributeInput $input
     * @return void
     * @throws AttributeException
     */
    public function validate(AttributeInput $input): void
    {
        if (!isset(AttributeTypes::FORMS[$input->getEntity()])) {
            throw new AttributeException(__('Unknown attribute type.'));
        }

        if ($input->getLabel() === '') {
            throw new AttributeException(__('Enter a label.'));
        }

        if (array_diff($input->getForms(), array_keys(AttributeTypes::FORMS[$input->getEntity()]))) {
            throw new AttributeException(__('Unknown form.'));
        }

        $this->assertRules($input);

        $this->assertReachable($input);

        if ($input->getId() !== 0) {
            return;
        }

        $this->assertNew($input);
    }

    /**
     * A new attribute also needs a code and an input type that stay for good.
     *
     * @param AttributeInput $input
     * @return void
     * @throws AttributeException
     */
    private function assertNew(AttributeInput $input): void
    {
        if (!preg_match('/^[a-z][a-z0-9_]{0,50}$/', $input->getCode())) {
            $message = __('The code starts with a letter and holds letters, digits and underscores.');
            throw new AttributeException($message);
        }

        if (!isset(AttributeTypes::BACKEND[$input->getInput()])) {
            throw new AttributeException(__('Unknown input type.'));
        }
    }

    /**
     * Limits must not contradict each other.
     *
     * @param AttributeInput $input
     * @return void
     * @throws AttributeException
     */
    private function assertRules(AttributeInput $input): void
    {
        $rules = $input->getValidateRules();
        if (($rules['min_text_length'] ?? 0) > ($rules['max_text_length'] ?? PHP_INT_MAX)) {
            throw new AttributeException(__('The shortest length is longer than the longest.'));
        }

        if (($rules['date_range_min'] ?? PHP_INT_MIN) > ($rules['date_range_max'] ?? PHP_INT_MAX)) {
            throw new AttributeException(__('The first date is after the last.'));
        }

        if (!preg_match('/^[a-z0-9,]*$/', (string) ($rules['file_extensions'] ?? ''))) {
            throw new AttributeException(__('A file extension holds only letters and digits.'));
        }
    }

    /**
     * Is the attribute put on any storefront page.
     *
     * @param AttributeInput $input
     * @return bool
     */
    private function hasStorefrontForm(AttributeInput $input): bool
    {
        foreach ($input->getForms() as $form) {
            if (strpos($form, 'adminhtml_') !== 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * A required attribute that is shown must be on a storefront page.
     *
     * @param AttributeInput $input
     * @return void
     * @throws AttributeException
     */
    private function assertReachable(AttributeInput $input): void
    {
        if (!$input->isRequired()) {
            return;
        }

        if (!$input->isVisible()) {
            return;
        }

        if ($this->hasStorefrontForm($input)) {
            return;
        }

        throw new AttributeException(__('Choose a storefront page for a required attribute that is shown there.'));
    }
}
