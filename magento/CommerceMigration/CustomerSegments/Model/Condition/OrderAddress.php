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
 * There is an order address of the customer that meets these.
 */
class OrderAddress extends AbstractCombine implements SegmentConditionInterface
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

    public const TYPE = ConditionTypes::PREFIX . 'Order\\Address';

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
                'value' => ConditionTypes::PREFIX . 'Order\\Address\\Attributes' . '|' . $code,
                'label' => $label,
            ];
        }

        return array_merge(parent::getNewChildSelectOptions(), $attributes, [
            $this->option(ConditionTypes::PREFIX . 'Order\\Address\\Type', 'Address Type'),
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
            'If Order Addresses match %1 of these Conditions:',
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
        return $this->facts->hasOrderAddress($subject, $this->filters($subject));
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
