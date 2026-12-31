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
 * A value of the customer's own record.
 */
class CustomerAttribute extends AbstractAttribute implements SegmentConditionInterface
{
    public const TYPE = ConditionTypes::PREFIX . 'Customer\\Attributes';

    protected const ENTITY = 'customer';

    /**
     * Does the customer meet it. A visitor never does.
     *
     * @param Subject $subject
     * @return bool
     */
    public function isMet(Subject $subject): bool
    {
        $attribute = $this->getAttributeObject();
        if (!$subject->getCustomerId()) {
            return false;
        }

        if (!$attribute->getId()) {
            return false;
        }

        $code = (string) $attribute->getAttributeCode();
        $static = $attribute->isStatic();
        $id = $static ? null : (int) $attribute->getId();
        if (in_array($code, ['default_billing', 'default_shipping'], true)) {
            $set = $this->facts->customerHas(
                $subject,
                $attribute->getBackendTable(),
                $id,
                $static ? "main.$code > 0" : '1 = 1'
            );

            return $this->getValue() === 'is_exists' ? $set : !$set;
        }

        $where = $this->where((string) $attribute->getFrontendInput(), $static ? "main.$code" : 'main.value');

        return $this->facts->customerHas($subject, $attribute->getBackendTable(), $id, $where);
    }

    /**
     * Events that may change the answer.
     *
     * @return string[]
     */
    public function getEvents(): array
    {
        $events = ['customer_save_commit_after'];
        if (in_array($this->getAttribute(), ['default_billing', 'default_shipping'], true)) {
            $events[] = 'customer_address_save_commit_after';
            $events[] = 'customer_address_delete_commit_after';
        }

        return $events;
    }

    /**
     * The SQL of the value.
     *
     * @param string $input
     * @param string $field
     * @return string
     */
    private function where(string $input, string $field): string
    {
        $operator = (string) $this->getOperator();
        $value = $this->getValue();
        if ($input === 'date') {
            $day = strtotime((string) $value);
            if ($day === false) {
                return '1 = 0';
            }

            if ($operator === '==') {
                return $this->facts->condition($field, '>=', date('Y-m-d 00:00:00', $day))
                    . ' AND ' . $this->facts->condition($field, '<=', date('Y-m-d 00:00:00', $day + 86400));
            }

            // "on or before" takes in the whole day.
            $value = $operator === '<=' ? date('Y-m-d 23:59:59', $day) : $value;
        }

        if ($input === 'multiselect') {
            $operator = ['==' => 'finset', '!=' => '!finset'][$operator] ?? $operator;
        }

        return $this->facts->condition($field, $operator, $value);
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
