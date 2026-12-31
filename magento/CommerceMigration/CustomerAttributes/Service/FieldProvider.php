<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Service;

use CommerceMigration\CustomerAttributes\Data\Field;
use CommerceMigration\CustomerAttributes\Model\AttributeTypes;
use Magento\Customer\Api\AddressMetadataInterface;
use Magento\Customer\Api\CustomerMetadataInterface;
use Magento\Customer\Api\Data\AttributeMetadataInterface;
use Magento\Eav\Model\Config;

/**
 * The custom attributes of one storefront form, with their current values.
 */
class FieldProvider
{
    /** @var Config */
    private Config $eavConfig;

    /** @var \Magento\Customer\Api\CustomerMetadataInterface */
    private CustomerMetadataInterface $customerMetadata;

    /** @var \Magento\Customer\Api\AddressMetadataInterface */
    private AddressMetadataInterface $addressMetadata;

    /**
     * Constructor.
     *
     * @param CustomerMetadataInterface $customerMetadata
     * @param AddressMetadataInterface $addressMetadata
     * @param Config $eavConfig
     */
    public function __construct(
        CustomerMetadataInterface $customerMetadata,
        AddressMetadataInterface $addressMetadata,
        Config $eavConfig
    ) {
        $this->customerMetadata = $customerMetadata;
        $this->addressMetadata = $addressMetadata;
        $this->eavConfig = $eavConfig;
    }

    /**
     * Fields to show, in order.
     *
     * @param string $entity
     * @param string $formCode
     * @param array $values
     * @return Field[]
     */
    public function get(string $entity, string $formCode, array $values): array
    {
        $metadata = $entity === AttributeTypes::ADDRESS ? $this->addressMetadata : $this->customerMetadata;
        $attributes = array_filter(
            $metadata->getAttributes($formCode),
            static fn ($attribute): bool => $attribute->isUserDefined() && $attribute->isVisible()
                && isset(AttributeTypes::BACKEND[$attribute->getFrontendInput()])
        );
        usort($attributes, static fn ($first, $second): int => $first->getSortOrder() <=> $second->getSortOrder());

        $field = fn ($attribute): Field => $this->field($entity, $attribute, $values);

        return array_map($field, array_values($attributes));
    }

    /**
     * One field with its value, or the default when there is none yet.
     *
     * @param string $entity
     * @param AttributeMetadataInterface $attribute
     * @param array $values
     * @return Field
     */
    private function field(string $entity, AttributeMetadataInterface $attribute, array $values): Field
    {
        $code = $attribute->getAttributeCode();
        $options = [];
        foreach ($attribute->getOptions() as $option) {
            if (!is_scalar($option->getValue())) {
                continue;
            }

            if ((string) $option->getValue() === '') {
                continue;
            }

            $options[(string) $option->getValue()] = (string) $option->getLabel();
        }

        $input = (string) $attribute->getFrontendInput();
        $value = $values[$code] ?? (string) $this->eavConfig->getAttribute($entity, $code)->getDefaultValue();

        return new Field(
            $code,
            (string) ($attribute->getStoreLabel() ?: $attribute->getFrontendLabel()),
            $input,
            $attribute->isRequired(),
            $options,
            $this->chosen($input, $value),
            (int) $attribute->getMultilineCount()
        );
    }

    /**
     * The value as the parts the field shows.
     *
     * @param string $input
     * @param mixed $value
     * @return string[]
     */
    private function chosen(string $input, $value): array
    {
        if (is_array($value)) {
            return $input === 'multiselect' || $input === 'multiline' ? array_map('strval', $value) : [''];
        }

        if ($input === 'multiselect') {
            return explode(',', (string) $value);
        }

        return $input === 'multiline' ? explode("\n", (string) $value) : [(string) $value];
    }
}
