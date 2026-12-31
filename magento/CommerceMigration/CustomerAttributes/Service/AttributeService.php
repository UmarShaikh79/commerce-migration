<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Service;

use CommerceMigration\CustomerAttributes\Data\AttributeInput;
use CommerceMigration\CustomerAttributes\Exception\AttributeException;
use CommerceMigration\CustomerAttributes\Model\AttributeTypes;
use CommerceMigration\CustomerAttributes\Validator\AttributeValidator;
use Magento\Customer\Model\Attribute;
use Magento\Customer\Model\AttributeFactory;
use Magento\Customer\Model\ResourceModel\Attribute as AttributeResource;
use Magento\Eav\Model\Config;
use Magento\Eav\Model\Entity\Attribute\Backend\ArrayBackend;
use Magento\Eav\Model\Entity\Attribute\Source\Boolean;
use Magento\Eav\Model\Entity\Attribute\SetFactory;
use Magento\Eav\Model\Entity\Attribute\Source\Table;

/**
 * Creates, changes and removes custom customer and address attributes.
 */
class AttributeService
{
    /** @var SalesColumns */
    private SalesColumns $columns;

    private const SOURCES = [
        'boolean' => Boolean::class,
        'select' => Table::class,
        'multiselect' => Table::class,
    ];

    /** @var \CommerceMigration\CustomerAttributes\Validator\AttributeValidator */
    private AttributeValidator $validator;

    /** @var \Magento\Customer\Model\AttributeFactory */
    private AttributeFactory $attributeFactory;

    /** @var \Magento\Customer\Model\ResourceModel\Attribute */
    private AttributeResource $resource;

    /** @var \Magento\Eav\Model\Config */
    private Config $eavConfig;

    /** @var \Magento\Eav\Model\Entity\Attribute\SetFactory */
    private SetFactory $setFactory;

    /**
     * Constructor.
     *
     * @param AttributeValidator $validator
     * @param AttributeFactory $attributeFactory
     * @param AttributeResource $resource
     * @param Config $eavConfig
     * @param SetFactory $setFactory
     * @param SalesColumns $columns
     */
    public function __construct(
        AttributeValidator $validator,
        AttributeFactory $attributeFactory,
        AttributeResource $resource,
        Config $eavConfig,
        SetFactory $setFactory,
        SalesColumns $columns
    ) {
        $this->validator = $validator;
        $this->attributeFactory = $attributeFactory;
        $this->resource = $resource;
        $this->eavConfig = $eavConfig;
        $this->setFactory = $setFactory;
        $this->columns = $columns;
    }

    /**
     * Save one attribute.
     *
     * @param AttributeInput $input
     * @return int
     * @throws AttributeException
     */
    public function save(AttributeInput $input): int
    {
        $this->validator->validate($input);
        $attribute = $input->getId() === 0 ? $this->create($input) : $this->load($input->getId());
        $settings = $input->getSettings();
        if ($settings->getWebsiteId() !== 0) {
            if ($input->getId() !== 0) {
                $this->saveForWebsite($attribute, $input);

                return (int) $attribute->getId();
            }
        }

        $attribute->addData([
            'frontend_label' => $input->getLabel(),
            'is_required' => (int) $input->isRequired(),
            'is_visible' => (int) $input->isVisible(),
            'sort_order' => $input->getSortOrder(),
            // The admin page of the record always shows the attribute.
            'used_in_forms' => array_values(array_unique(array_merge($input->getForms(), [
                $input->getEntity() === AttributeTypes::ADDRESS ? 'adminhtml_customer_address' : 'adminhtml_customer',
            ]))),
        ] + $settings->getGridFlags());
        if ($settings->getStoreLabels() !== []) {
            $attribute->setData('store_labels', $settings->getStoreLabels());
        }

        $this->changeOptions($attribute, $input);
        $this->changeText($attribute, $input);
        $this->resource->save($attribute);
        $this->eavConfig->clear();
        $this->columns->add($input->getEntity(), $attribute->getAttributeCode(), $attribute->getBackendType());

        return (int) $attribute->getId();
    }

    /**
     * Remove an attribute and its values.
     *
     * @param int $attributeId
     * @return void
     * @throws AttributeException
     */
    public function delete(int $attributeId): void
    {
        $attribute = $this->load($attributeId);
        $entity = (string) $attribute->getEntityType()->getEntityTypeCode();
        $code = (string) $attribute->getAttributeCode();
        $this->resource->delete($attribute);
        $this->eavConfig->clear();
        $this->columns->remove($entity, $code);
    }

    /**
     * Only attributes a user added may be changed here.
     *
     * @param int $attributeId
     * @return Attribute
     * @throws AttributeException
     */
    public function load(int $attributeId): Attribute
    {
        $attribute = $this->attributeFactory->create();
        $this->resource->load($attribute, $attributeId);
        if (!$attribute->getId()) {
            throw new AttributeException(__('The attribute does not exist.'));
        }

        if (!$attribute->getIsUserDefined()) {
            throw new AttributeException(__('The attribute does not exist.'));
        }

        return $attribute;
    }

    /**
     * A new attribute in the default set of its entity, so that values can be saved.
     *
     * @param AttributeInput $input
     * @return Attribute
     * @throws AttributeException
     */
    private function create(AttributeInput $input): Attribute
    {
        $type = $this->eavConfig->getEntityType($input->getEntity());
        if ($this->eavConfig->getAttribute($input->getEntity(), $input->getCode())->getId()) {
            throw new AttributeException(__('An attribute with the code %1 already exists.', $input->getCode()));
        }

        $setId = (int) $type->getDefaultAttributeSetId();
        $set = $this->setFactory->create();
        $attribute = $this->attributeFactory->create();
        $attribute->setData([
            'entity_type_id' => $type->getId(),
            'attribute_code' => $input->getCode(),
            'frontend_input' => $input->getInput(),
            'backend_type' => AttributeTypes::BACKEND[$input->getInput()],
            'source_model' => self::SOURCES[$input->getInput()] ?? null,
            'backend_model' => $input->getInput() === 'multiselect' ? ArrayBackend::class : null,
            'is_user_defined' => 1,
            'is_system' => 0,
            'attribute_set_id' => $setId,
            'attribute_group_id' => (int) $set->getDefaultGroupId($setId),
        ]);

        return $attribute;
    }

    /**
     * Option labels, order, removals and additions.
     *
     * @param Attribute $attribute
     * @param AttributeInput $input
     * @return void
     */
    private function changeOptions(Attribute $attribute, AttributeInput $input): void
    {
        if (!in_array($attribute->getFrontendInput(), ['select', 'multiselect'], true)) {
            return;
        }

        $settings = $input->getSettings();
        $values = [];
        $order = [];
        foreach ($input->getOptions() as $index => $label) {
            $values['option_' . $index] = [0 => $label];
        }

        foreach ($settings->getOptionLabels() as $optionId => $labels) {
            if (($labels[0] ?? '') === '') {
                continue;
            }

            $values[$optionId] = $labels;
            $order[$optionId] = $settings->getOptionOrder()[$optionId] ?? 0;
        }

        $delete = [];
        foreach ($input->getRemovedOptions() as $optionId) {
            $values[$optionId] = $values[$optionId] ?? [];
            $delete[$optionId] = '1';
        }

        if ($values !== []) {
            $attribute->setData('option', ['value' => $values, 'order' => $order, 'delete' => $delete]);
        }

        if ($settings->getDefaultOptions() !== null) {
            $attribute->setData('default', array_diff($settings->getDefaultOptions(), $input->getRemovedOptions()));
        }
    }

    /**
     * Checks, filter, default and line count, by the kind of input.
     *
     * @param Attribute $attribute
     * @param AttributeInput $input
     * @return void
     */
    private function changeText(Attribute $attribute, AttributeInput $input): void
    {
        $type = (string) $attribute->getFrontendInput();
        $settings = $input->getSettings();
        $attribute->setData('validate_rules', $input->getValidateRules() ?: null);
        if (in_array($type, AttributeTypes::TEXT, true)) {
            $attribute->setData('input_filter', $settings->getInputFilter() ?: null);
        }

        if (in_array($type, ['text', 'textarea', 'date', 'boolean'], true)) {
            $default = $settings->getDefaultValue();
            $attribute->setData('default_value', $default === '' ? null : $default);
        }

        if ($type === 'multiline') {
            $attribute->setData('multiline_count', max(2, min(20, $settings->getLineCount())));
        }
    }

    /**
     * Values that differ on one website.
     *
     * @param Attribute $attribute
     * @param AttributeInput $input
     * @return void
     */
    private function saveForWebsite(Attribute $attribute, AttributeInput $input): void
    {
        $settings = $input->getSettings();
        $attribute->setWebsite($settings->getWebsiteId());
        $this->resource->load($attribute, $attribute->getId());
        $attribute->addData([
            'scope_is_required' => (int) $input->isRequired(),
            'scope_is_visible' => (int) $input->isVisible(),
            'scope_default_value' => $settings->getDefaultValue() === '' ? null : $settings->getDefaultValue(),
            'scope_multiline_count' => $settings->getLineCount() ?: null,
        ]);
        $this->resource->save($attribute);
        $this->eavConfig->clear();
    }
}
