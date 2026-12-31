<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Service\Target;

use CommerceMigration\ScheduledContent\Data\Field;
use CommerceMigration\ScheduledContent\Exception\ChangeException;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;

/**
 * The attributes of products or categories that can be given a new value.
 */
class AttributeFields
{
    private const INPUTS = [
        'text' => 'text', 'textarea' => 'textarea', 'price' => 'number', 'weight' => 'number', 'date' => 'date',
        'datetime' => 'date', 'select' => 'select', 'boolean' => 'select', 'multiselect' => 'text',
    ];

    private const LEFT_OUT = [
        'url_key', 'url_path', 'has_options', 'required_options', 'category_ids', 'quantity_and_stock_status',
        'created_at', 'updated_at', 'children_count', 'path', 'position', 'level', 'all_children', 'children',
        'path_in_store',
    ];

    /** @var EavConfig */
    private EavConfig $eavConfig;

    /**
     * Constructor.
     *
     * @param EavConfig $eavConfig
     */
    public function __construct(EavConfig $eavConfig)
    {
        $this->eavConfig = $eavConfig;
    }

    /**
     * The fields of an entity type.
     *
     * @param string $entityType
     * @return array<string, Field>
     */
    public function fields(string $entityType): array
    {
        $fields = [];
        foreach ($this->eavConfig->getEntityAttributes($entityType) as $code => $attribute) {
            $input = self::INPUTS[(string) $attribute->getFrontendInput()] ?? null;
            if ($input === null) {
                continue;
            }

            if ($attribute->getBackendType() === 'static') {
                continue;
            }

            if (in_array($code, self::LEFT_OUT, true)) {
                continue;
            }

            $label = (string) ($attribute->getDefaultFrontendLabel() ?: $code);
            $options = $input === 'select' ? $this->options($attribute) : [];
            $fields[$code] = new Field($code, $label, $input, $options, (bool) $attribute->getIsRequired());
        }

        uasort($fields, static fn (Field $a, Field $b): int => strcasecmp($a->label, $b->label));

        return $fields;
    }

    /**
     * One attribute that may be changed.
     *
     * @param string $entityType
     * @param string $code
     * @return AbstractAttribute
     * @throws ChangeException
     */
    public function attribute(string $entityType, string $code): AbstractAttribute
    {
        if (!isset($this->fields($entityType)[$code])) {
            throw new ChangeException(__('The field %1 cannot be scheduled.', $code));
        }

        return $this->eavConfig->getAttribute($entityType, $code);
    }

    /**
     * What a list attribute offers.
     *
     * @param AbstractAttribute $attribute
     * @return array<int, array{value: string, label: string}>
     */
    private function options(AbstractAttribute $attribute): array
    {
        $options = [];
        foreach ($attribute->getSource()->getAllOptions() as $option) {
            if (!is_array($option['value'])) {
                $options[] = ['value' => (string) $option['value'], 'label' => (string) $option['label']];
            }
        }

        return $options;
    }
}
