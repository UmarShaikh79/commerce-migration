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
 * A value of an address used on an order.
 */
class OrderAddressAttribute extends AbstractAttribute implements FilterInterface
{
    public const TYPE = ConditionTypes::PREFIX . 'Order\\Address\\Attributes';

    protected const ENTITY = 'customer_address';

    /**
     * Filter on the order address.
     *
     * @param Subject $subject
     * @param string $dateField
     * @return string|null
     */
    public function getFilter(Subject $subject, string $dateField): ?string
    {
        $attribute = $this->getAttributeObject();
        if (!$attribute->getId()) {
            return '1 = 0';
        }

        $table = $attribute->getIsUserDefined() ? 'extra_order_address' : 'order_address';

        return $this->facts->condition(
            $table . '.' . $attribute->getAttributeCode(),
            (string) $this->getOperator(),
            $this->getValue()
        );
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

    /**
     * The row of the builder.
     *
     * @return string
     */
    public function asHtml()
    {
        return $this->getTypeElementHtml() . $this->getAttributeElementHtml() . ' '
            . $this->getOperatorElementHtml() . ' ' . $this->getValueElementHtml() . $this->getRemoveLinkHtml();
    }
}
