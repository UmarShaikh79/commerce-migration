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
 * A value of one of the customer's addresses.
 */
class AddressAttribute extends AbstractAttribute implements FilterInterface
{
    public const TYPE = ConditionTypes::PREFIX . 'Customer\\Address\\Attributes';

    protected const ENTITY = 'customer_address';

    /**
     * Filter on the address.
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

        $operator = (string) $this->getOperator();
        if ($attribute->isStatic()) {
            $column = 'address.' . $attribute->getAttributeCode();

            return $this->facts->condition($column, $operator, $this->getValue());
        }

        return $this->facts->addressValueFilter(
            $attribute->getBackendTable(),
            (int) $attribute->getId(),
            $operator,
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
        return ['customer_address_save_commit_after', 'customer_address_delete_commit_after'];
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
