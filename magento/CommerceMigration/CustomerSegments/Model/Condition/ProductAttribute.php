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
use Magento\Eav\Model\Config;
use Magento\Rule\Model\Condition\Context;

/**
 * Only rows of products with an attribute value.
 */
class ProductAttribute extends AbstractCondition implements FilterInterface
{
    public const TYPE = ConditionTypes::PREFIX . 'Product\\Attributes';

    /** @var Config */
    private Config $eavConfig;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Facts $facts
     * @param Config $eavConfig
     * @param array $data
     */
    public function __construct(Context $context, Facts $facts, Config $eavConfig, array $data = [])
    {
        $this->eavConfig = $eavConfig;
        parent::__construct($context, $facts, $data);
    }

    /**
     * Product attributes marked for promotion rules.
     *
     * @return $this
     */
    public function loadAttributeOptions()
    {
        $names = ['category_ids' => __('Category'), 'attribute_set_id' => __('Attribute Set'), 'sku' => __('SKU')];
        foreach ($this->eavConfig->getEntityAttributes('catalog_product') as $attribute) {
            if (!$attribute->getData('is_used_for_promo_rules')) {
                continue;
            }

            if (!$attribute->getFrontendLabel()) {
                continue;
            }

            $names[$attribute->getAttributeCode()] = (string) $attribute->getFrontendLabel();
        }

        $this->setAttributeOption($names);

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
     * Kind of value.
     *
     * @return string
     */
    public function getInputType()
    {
        if ($this->getAttribute() === 'category_ids') {
            return 'string';
        }

        $input = (string) $this->getAttributeObject()->getFrontendInput();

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
        if (!$this->hasData('value_select_options')) {
            $uses = $this->getAttribute() !== 'category_ids' && $this->getAttributeObject()->usesSource();
            $options = $uses ? $this->getAttributeObject()->getSource()->getAllOptions() : [];
            $this->setData('value_select_options', $options);
        }

        return $this->getData('value_select_options');
    }

    /**
     * Filter on the item's product.
     *
     * @param Subject $subject
     * @param string $dateField
     * @return string|null
     */
    public function getFilter(Subject $subject, string $dateField): ?string
    {
        $code = (string) $this->getAttribute();
        $attribute = $code === 'category_ids' ? null : $this->getAttributeObject();
        if ($attribute) {
            if (!$attribute->getId()) {
                return '1 = 0';
            }
        }

        $ids = $this->facts->productIds(
            $subject->getWebsiteId(),
            $code,
            $attribute ? $attribute->getBackendTable() : '',
            $attribute && !$attribute->isStatic() ? (int) $attribute->getId() : null,
            (string) $this->getOperator(),
            $this->getValue()
        );

        return $ids ? 'item.product_id IN (' . implode(',', $ids) . ')' : '1 = 0';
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

    /**
     * No events of its own.
     *
     * @return string[]
     */
    public function getEvents(): array
    {
        return [];
    }

    /**
     * The attribute.
     *
     * @return \Magento\Eav\Model\Entity\Attribute\AbstractAttribute
     */
    private function getAttributeObject()
    {
        return $this->eavConfig->getAttribute('catalog_product', (string) $this->getAttribute());
    }
}
