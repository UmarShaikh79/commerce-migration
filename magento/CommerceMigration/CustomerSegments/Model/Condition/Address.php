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
use CommerceMigration\CustomerSegments\Model\ResourceModel\Facts;
use Magento\Rule\Model\Condition\Context;

/**
 * There is an address of the customer that meets these.
 */
class Address extends AbstractCombine implements SegmentConditionInterface
{
    /** @var Menu */
    private Menu $menu;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Facts $facts
     * @param Menu $menu
     * @param array $data
     */
    public function __construct(Context $context, Facts $facts, Menu $menu, array $data = [])
    {
        $this->menu = $menu;
        parent::__construct($context, $facts, $data);
    }

    public const TYPE = ConditionTypes::PREFIX . 'Customer\\Address';

    /**
     * What can be added inside.
     *
     * @return array
     */
    public function getNewChildSelectOptions()
    {
        $attributes = [];
        foreach ($this->menu->attributes('customer_address') as $code => $label) {
            $attributes[] = [
                'value' => ConditionTypes::PREFIX . 'Customer\\Address\\Attributes' . '|' . $code,
                'label' => $label,
            ];
        }

        return array_merge(parent::getNewChildSelectOptions(), $attributes, [
            $this->option(ConditionTypes::PREFIX . 'Customer\\Address\\DefaultAddress', 'Default Address'),
            $this->option(ConditionTypes::PREFIX . 'Customer\\Address\\Region', 'Has State/Province'),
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
            'If Customer Addresses match %1 of these Conditions:',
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
        return $subject->getCustomerId() > 0 && $this->facts->hasAddress($subject, $this->filters($subject));
    }

    /**
     * Events that may change the answer.
     *
     * @return string[]
     */
    protected function getOwnEvents(): array
    {
        return [];
    }
}
