<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Model\Condition;

use CommerceMigration\TargetRules\Model\ConditionTypes;
use Magento\Rule\Model\Condition\Product\AbstractProduct;

/**
 * One test on a product attribute or its categories.
 */
class Attributes extends AbstractProduct
{
    /** The stored name of this kind of test. */
    protected const TYPE = ConditionTypes::SOURCE_ATTRIBUTE;

    /**
     * The stored name, which the builder sends back with the form.
     *
     * @return string
     */
    public function getType()
    {
        return static::TYPE;
    }

    /**
     * The attributes that can be tested.
     *
     * @return array
     */
    public function getNewChildSelectOptions()
    {
        $options = [];
        foreach ($this->loadAttributeOptions()->getAttributeOption() as $code => $label) {
            if ($code === 'status') {
                continue;
            }

            $options[] = ['value' => static::TYPE . '|' . $code, 'label' => $label];
        }

        return ['value' => $options, 'label' => __('Product Attributes')];
    }
}
