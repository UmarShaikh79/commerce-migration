<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Model\Condition;

use CommerceMigration\CustomerSegments\Data\Subject;
use CommerceMigration\CustomerSegments\Model\ConditionTypes;

/**
 * The address is the default one.
 */
class DefaultAddress extends AbstractCondition implements FilterInterface
{
    public const TYPE = ConditionTypes::PREFIX . 'Customer\\Address\\DefaultAddress';

    /** @var mixed */
    protected $_inputType = 'select';

    /**
     * Choices of the value.
     *
     * @return $this
     */
    public function loadValueOptions()
    {
        $this->setValueOption(['default_billing' => __('Billing'), 'default_shipping' => __('Shipping')]);

        return $this;
    }

    /**
     * Kind of form field.
     *
     * @return string
     */
    public function getValueElementType()
    {
        return 'select';
    }

    /**
     * The row of the builder.
     *
     * @return string
     */
    public function asHtml()
    {
        return $this->sentence('Customer Address is Default %2 Address');
    }

    /**
     * The filter.
     *
     * @param Subject $subject
     * @param string $dateField
     * @return string|null
     */
    public function getFilter(Subject $subject, string $dateField): ?string
    {
        // The stored "is not" never had an effect on the store this comes from, so members stay the same.
        return $this->facts->defaultAddressFilter((string) $this->getValue());
    }

    /**
     * Events that may change the answer.
     *
     * @return string[]
     */
    public function getEvents(): array
    {
        return [
            'customer_address_save_commit_after',
            'customer_save_commit_after',
            'customer_address_delete_commit_after',
        ];
    }
}
