<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Model\Condition;

use CommerceMigration\CustomerSegments\Model\ResourceModel\Facts;
use Magento\Rule\Model\Condition\Context;

/**
 * Base of the single conditions. The stored type name is the one the existing data uses.
 */
abstract class AbstractCondition extends \Magento\Rule\Model\Condition\AbstractCondition
{
    public const TYPE = '';

    /** @var Facts */
    protected Facts $facts;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Facts $facts
     * @param array $data
     */
    public function __construct(Context $context, Facts $facts, array $data = [])
    {
        $this->facts = $facts;
        parent::__construct($context, $data);
        $this->setType(static::TYPE);
    }

    /**
     * Operators by kind of value.
     *
     * @return array
     */
    public function getDefaultOperatorInputByType()
    {
        if (null === $this->_defaultOperatorInputByType) {
            parent::getDefaultOperatorInputByType();
            $this->_defaultOperatorInputByType['numeric'] = ['==', '!=', '>=', '>', '<=', '<'];
            $this->_defaultOperatorInputByType['string'] = ['==', '!=', '{}', '!{}'];
            $this->_defaultOperatorInputByType['multiselect'] = ['==', '!=', '[]', '![]'];
            $this->_arrayInputTypes = ['multiselect'];
        }

        return $this->_defaultOperatorInputByType;
    }

    /**
     * Operator labels.
     *
     * @return array
     */
    public function getDefaultOperatorOptions()
    {
        if (null === $this->_defaultOperatorOptions) {
            $this->_defaultOperatorOptions = parent::getDefaultOperatorOptions();
            $this->_defaultOperatorOptions['[]'] = __('contains');
            $this->_defaultOperatorOptions['![]'] = __('does not contain');
        }

        return $this->_defaultOperatorOptions;
    }

    /**
     * The sentence shown in the builder.
     *
     * @param string $sentence With %1 for the operator and %2 for the value.
     * @return string
     */
    protected function sentence(string $sentence): string
    {
        return $this->getTypeElementHtml()
            . __($sentence, $this->getOperatorElementHtml(), $this->getValueElementHtml())
            . $this->getRemoveLinkHtml();
    }
}
