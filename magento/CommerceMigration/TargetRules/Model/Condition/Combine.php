<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Model\Condition;

use CommerceMigration\TargetRules\Model\ConditionTypes;
use Magento\Rule\Model\Condition\Combine as CoreCombine;
use Magento\Rule\Model\Condition\Context;

/**
 * A group of tests on the product being shown.
 */
class Combine extends CoreCombine
{
    /** @var Attributes */
    private Attributes $attributes;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Attributes $attributes
     * @param array $data
     */
    public function __construct(Context $context, Attributes $attributes, array $data = [])
    {
        $this->attributes = $attributes;
        parent::__construct($context, $data);
        $this->setType(ConditionTypes::SOURCE_GROUP);
    }

    /**
     * What can be added to the group.
     *
     * @return array
     */
    public function getNewChildSelectOptions()
    {
        return array_merge_recursive(parent::getNewChildSelectOptions(), [
            ['value' => ConditionTypes::SOURCE_GROUP, 'label' => __('Conditions Combination')],
            $this->attributes->getNewChildSelectOptions(),
        ]);
    }
}
