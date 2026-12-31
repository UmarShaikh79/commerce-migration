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
 * Quantity of products bought.
 */
class PurchasedQuantity extends AbstractCombine implements SegmentConditionInterface
{
    public const TYPE = ConditionTypes::PREFIX . 'Sales\\Purchasedquantity';

    protected const INITIAL_VALUE = null;

    /** @var mixed */
    protected $_inputType = 'numeric';

    /**
     * Total or average.
     *
     * @return $this
     */
    public function loadAttributeOptions()
    {
        $this->setAttributeOption(['total' => __('Total'), 'average' => __('Average')]);

        return $this;
    }

    /**
     * A number is typed, so the group's own "true or false" choices do not apply.
     *
     * @return $this
     */
    public function loadValueOptions()
    {
        $this->setValueOption([]);

        return $this;
    }

    /**
     * The value is typed.
     *
     * @return string
     */
    public function getValueElementType()
    {
        return 'text';
    }

    /**
     * Number operators.
     *
     * @return array
     */
    public function getDefaultOperatorInputByType()
    {
        return ['numeric' => ['==', '!=', '>=', '>', '<=', '<']];
    }

    /**
     * Operator labels.
     *
     * @return $this
     */
    public function loadOperatorOptions()
    {
        $this->setOperatorOption([
            '==' => __('is'),
            '!=' => __('is not'),
            '>=' => __('equals or greater than'),
            '>' => __('greater than'),
            '<=' => __('equals or less than'),
            '<' => __('less than'),
        ]);

        return $this;
    }

    /**
     * What can be added inside.
     *
     * @return array
     */
    public function getNewChildSelectOptions()
    {
        return array_merge(parent::getNewChildSelectOptions(), [
            $this->option(ConditionTypes::PREFIX . 'Order\\Status', 'Order Status'),
            $this->option(ConditionTypes::PREFIX . 'Uptodate', 'Up To Date'),
            $this->option(ConditionTypes::PREFIX . 'Daterange', 'Date Range'),
        ]);
    }

    /**
     * The sentence of the builder.
     *
     * @return string
     */
    public function asHtml()
    {
        return $this->getTypeElementHtml() . __(
            'Purchased Quantity %1 %2 %3 while %4 of these Conditions match:',
            $this->getAttributeElementHtml(),
            $this->getOperatorElementHtml(),
            $this->getValueElementHtml(),
            $this->getAggregatorElement()->getHtml()
        ) . $this->getRemoveLinkHtml();
    }

    /**
     * Is it met.
     *
     * @param Subject $subject
     * @return bool
     */
    public function isMet(Subject $subject): bool
    {
        return $this->facts->ordersMeet(
            $subject,
            $this->getAttribute() === 'average' ? 'quantity_average' : 'quantity_total',
            (string) $this->getOperator(),
            (string) $this->getValue(),
            $this->filters($subject, 'sales_order.created_at')
        );
    }

    /**
     * Events that may change the answer.
     *
     * @return string[]
     */
    protected function getOwnEvents(): array
    {
        return ['sales_order_save_commit_after'];
    }
}
