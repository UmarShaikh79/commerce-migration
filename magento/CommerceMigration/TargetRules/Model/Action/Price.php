<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Model\Action;

use CommerceMigration\TargetRules\Model\ConditionTypes;
use Magento\Rule\Model\Condition\AbstractCondition;
use Magento\Rule\Model\Condition\Context;

/**
 * Price of the offered product as a percentage of the price of the product shown.
 */
class Price extends AbstractCondition
{
    /**
     * Constructor.
     *
     * @param Context $context
     * @param array $data
     */
    public function __construct(Context $context, array $data = [])
    {
        parent::__construct($context, $data);
        $this->setType(ConditionTypes::TARGET_PRICE);
        $this->setValue(100);
    }

    /**
     * The comparisons offered.
     *
     * @return $this
     */
    public function loadOperatorOptions()
    {
        parent::loadOperatorOptions();
        $this->setOperatorOption([
            '==' => __('equal to'),
            '>' => __('more'),
            '>=' => __('equals or greater than'),
            '<' => __('less'),
            '<=' => __('equals or less than'),
        ]);
        $this->setOperatorByInputType(['string' => ['==', '>', '>=', '<', '<=']]);

        return $this;
    }

    /**
     * The condition in the builder.
     *
     * @return string
     */
    public function asHtml()
    {
        return $this->getTypeElementHtml() . __(
            'Product Price is %1 %2% of Matched Product(s) Price',
            $this->getOperatorElementHtml(),
            $this->getValueElementHtml()
        ) . $this->getRemoveLinkHtml();
    }

    /**
     * The condition as stored.
     *
     * @param array $arrAttributes
     * @return array
     */
    public function asArray(array $arrAttributes = [])
    {
        $array = parent::asArray($arrAttributes);
        $array['attribute'] = 'price';

        return $array;
    }
}
