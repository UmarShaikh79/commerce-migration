<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Model\Condition;

use CommerceMigration\CustomerSegments\Model\ResourceModel\Facts;
use Magento\Directory\Model\Config\Source\Allregion;
use Magento\Directory\Model\Config\Source\Country;
use Magento\Eav\Model\Config;
use Magento\Rule\Model\Condition\Context;

/**
 * A condition on an attribute an administrator picked.
 */
abstract class AbstractAttribute extends AbstractCondition
{
    protected const ENTITY = '';

    /** @var Config */
    protected Config $eavConfig;

    /** @var Menu */
    private Menu $menu;

    /** @var Country */
    private Country $countries;

    /** @var Allregion */
    private Allregion $regions;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Facts $facts
     * @param Config $eavConfig
     * @param Menu $menu
     * @param Country $countries
     * @param Allregion $regions
     * @param array $data
     */
    public function __construct(
        Context $context,
        Facts $facts,
        Config $eavConfig,
        Menu $menu,
        Country $countries,
        Allregion $regions,
        array $data = []
    ) {
        $this->eavConfig = $eavConfig;
        $this->menu = $menu;
        $this->countries = $countries;
        $this->regions = $regions;
        parent::__construct($context, $facts, $data);
    }

    /**
     * Attribute names for the builder.
     *
     * @return $this
     */
    public function loadAttributeOptions()
    {
        $this->setAttributeOption($this->menu->attributes(static::ENTITY));

        return $this;
    }

    /**
     * The attribute name is not changed once added.
     *
     * @return \Magento\Framework\Data\Form\Element\AbstractElement
     */
    public function getAttributeElement()
    {
        $element = parent::getAttributeElement();
        $element->setShowAsText(true);

        return $element;
    }

    /**
     * The attribute.
     *
     * @return \Magento\Eav\Model\Entity\Attribute\AbstractAttribute
     */
    protected function getAttributeObject()
    {
        return $this->eavConfig->getAttribute(static::ENTITY, (string) $this->getAttribute());
    }

    /**
     * Kind of value, which decides the operators.
     *
     * @return string
     */
    public function getInputType()
    {
        if (in_array($this->getAttribute(), ['country_id', 'region_id', 'default_billing', 'default_shipping'], true)) {
            return 'select';
        }

        $input = (string) $this->getAttributeObject()->getFrontendInput();
        if ($input === 'boolean') {
            return 'select';
        }

        return in_array($input, ['select', 'multiselect', 'date'], true) ? $input : 'string';
    }

    /**
     * Kind of form field.
     *
     * @return string
     */
    public function getValueElementType()
    {
        $type = $this->getInputType();

        return $type === 'string' ? 'text' : $type;
    }

    /**
     * Choices of a value.
     *
     * @return array
     */
    public function getValueSelectOptions()
    {
        if ($this->hasData('value_select_options')) {
            return $this->getData('value_select_options');
        }

        $options = $this->choices((string) $this->getAttribute());

        $this->setData('value_select_options', $options);

        return $options;
    }

    /**
     * Dates are typed, not picked from a list.
     *
     * @return bool
     */
    public function getExplicitApply()
    {
        return $this->getInputType() === 'date';
    }

    /**
     * The list the value of this attribute is picked from.
     *
     * @param string $code
     * @return array
     */
    private function choices(string $code): array
    {
        if ($code === 'country_id') {
            return $this->countries->toOptionArray();
        }

        if ($code === 'region_id') {
            return $this->regions->toOptionArray();
        }

        if (in_array($code, ['default_billing', 'default_shipping'], true)) {
            return [
                ['value' => 'is_exists', 'label' => __('exists')],
                ['value' => 'is_not_exists', 'label' => __('does not exist')],
            ];
        }

        if (!$this->getAttributeObject()->usesSource()) {
            return [];
        }

        $empty = $this->getAttributeObject()->getFrontendInput() !== 'multiselect';

        return $this->getAttributeObject()->getSource()->getAllOptions($empty);
    }
}
