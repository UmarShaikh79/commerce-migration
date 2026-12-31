<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Model\Action;

use CommerceMigration\TargetRules\Model\Condition\Attributes as SourceAttributes;
use CommerceMigration\TargetRules\Model\ConditionTypes;
use Magento\Backend\Helper\Data as BackendHelper;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\ProductCategoryList;
use Magento\Catalog\Model\ProductFactory;
use Magento\Catalog\Model\ProductTypes\ConfigInterface;
use Magento\Catalog\Model\ResourceModel\Product as ProductResource;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Eav\Model\ResourceModel\Entity\Attribute\Set\Collection as SetCollection;
use Magento\Framework\Locale\FormatInterface;
use Magento\Rule\Block\Editable;
use Magento\Rule\Model\Condition\Context;

/**
 * One test on the products to offer, against a fixed value or against the product shown.
 */
class Attributes extends SourceAttributes
{
    public const CONSTANT = 'constant';
    public const SAME_AS = 'same_as';
    public const CHILD_OF = 'child_of';

    protected const TYPE = ConditionTypes::TARGET_ATTRIBUTE;

    /** @var ConfigInterface */
    private $productTypes;

    /** @var Editable */
    private $editable;

    /**
     * The product condition of Magento, with the product types and the inline editor.
     *
     * @param Context $context
     * @param BackendHelper $backendData
     * @param EavConfig $config
     * @param ProductFactory $productFactory
     * @param ProductRepositoryInterface $productRepository
     * @param ProductResource $productResource
     * @param SetCollection $attrSetCollection
     * @param FormatInterface $localeFormat
     * @param ConfigInterface $productTypes
     * @param Editable $editable
     * @param array $data
     * @param ProductCategoryList|null $categoryList
     * @SuppressWarnings(PHPMD.ExcessiveParameterList)
     */
    public function __construct(
        Context $context,
        BackendHelper $backendData,
        EavConfig $config,
        ProductFactory $productFactory,
        ProductRepositoryInterface $productRepository,
        ProductResource $productResource,
        SetCollection $attrSetCollection,
        FormatInterface $localeFormat,
        ConfigInterface $productTypes,
        Editable $editable,
        array $data = [],
        ?ProductCategoryList $categoryList = null
    ) {
        $this->productTypes = $productTypes;
        $this->editable = $editable;
        parent::__construct(
            $context,
            $backendData,
            $config,
            $productFactory,
            $productRepository,
            $productResource,
            $attrSetCollection,
            $localeFormat,
            $data,
            $categoryList
        );
    }

    /**
     * The product type can be tested too.
     *
     * @param array $attributes
     * @return void
     */
    protected function _addSpecialAttributes(array &$attributes)
    {
        parent::_addSpecialAttributes($attributes);
        $attributes['type_id'] = __('Type');
    }

    /**
     * Choices of the product type.
     *
     * @return array
     */
    public function getValueSelectOptions()
    {
        if ($this->getAttribute() === 'type_id') {
            if (!$this->getData('value_select_options')) {
                $options = [];
                foreach ($this->productTypes->getAll() as $code => $type) {
                    $options[] = ['value' => $code, 'label' => __($type['label'])];
                }

                $this->setData('value_select_options', $options);
            }
        }

        return parent::getValueSelectOptions();
    }

    /**
     * The kind of value.
     *
     * @return string
     */
    public function getInputType()
    {
        return $this->getAttribute() === 'type_id' ? 'select' : parent::getInputType();
    }

    /**
     * The field of the value.
     *
     * @return string
     */
    public function getValueElementType()
    {
        return $this->getAttribute() === 'type_id' ? 'select' : parent::getValueElementType();
    }

    /**
     * Ways the value can be given.
     *
     * @return array
     */
    public function getValueTypeOptions(): array
    {
        $options = [['value' => self::CONSTANT, 'label' => __('Constant Value')]];
        if ($this->getAttribute() === 'category_ids') {
            $options[] = ['value' => self::SAME_AS, 'label' => __('the Same as Matched Product Categories')];
            $options[] = ['value' => self::CHILD_OF, 'label' => __('the Child of the Matched Product Categories')];

            return $options;
        }

        $options[] = ['value' => self::SAME_AS, 'label' => __('Matched Product %1', $this->getAttributeName())];

        return $options;
    }

    /**
     * The condition in the builder.
     *
     * @return string
     */
    public function asHtml()
    {
        return (string) __(
            'Product %1%2%3%4%5%6%7',
            $this->getTypeElementHtml(),
            $this->getAttributeElementHtml(),
            $this->getOperatorElementHtml(),
            $this->getValueTypeHtml(),
            $this->getValueElementHtml(),
            $this->getRemoveLinkHtml(),
            $this->getChooserContainerHtml()
        );
    }

    /**
     * Read a stored condition.
     *
     * @param array $arr
     * @return $this
     */
    public function loadArray($arr)
    {
        parent::loadArray($arr);
        $this->setValueType($arr['value_type'] ?? self::CONSTANT);

        return $this;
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
        $array['value_type'] = $this->getValueType();

        return $array;
    }

    /**
     * The choice of how the value is given.
     *
     * @return string
     */
    private function getValueTypeHtml(): string
    {
        $options = $this->getValueTypeOptions();
        $current = $this->getValueType() ?: self::CONSTANT;
        $names = array_column($options, 'label', 'value');

        return $this->getForm()->addField(
            $this->getPrefix() . '__' . $this->getId() . '__value_type',
            'select',
            [
                'name' => $this->elementName . '[' . $this->getPrefix() . '][' . $this->getId() . '][value_type]',
                'values' => $options,
                'value' => $current,
                'value_name' => $names[$current] ?? '...',
                'class' => 'value-type-chooser',
            ]
        )->setRenderer($this->editable)->getHtml();
    }
}
