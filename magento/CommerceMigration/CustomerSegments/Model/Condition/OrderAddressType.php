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
 * The order address is a shipping or billing one.
 */
class OrderAddressType extends AbstractCondition implements FilterInterface
{
    public const TYPE = ConditionTypes::PREFIX . 'Order\\Address\\Type';

    /** @var mixed */
    protected $_inputType = 'select';

    /**
     * Choices of the value.
     *
     * @return $this
     */
    public function loadValueOptions()
    {
        $this->setValueOption(['shipping' => __('Shipping'), 'billing' => __('Billing')]);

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
        return $this->sentence('Order Address %1 a %2 Address');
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
        return $this->facts->condition('order_address.address_type', (string) $this->getOperator(), $this->getValue());
    }

    /**
     * Events that may change the answer.
     *
     * @return string[]
     */
    public function getEvents(): array
    {
        return ['sales_order_save_commit_after'];
    }
}
