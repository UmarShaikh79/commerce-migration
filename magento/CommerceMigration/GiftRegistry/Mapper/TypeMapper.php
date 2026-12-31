<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Mapper;

use CommerceMigration\GiftRegistry\Data\Attribute;
use CommerceMigration\GiftRegistry\Data\Type;

/**
 * Reads a type's row and the XML that defines its fields.
 */
class TypeMapper
{
    /**
     * One type.
     *
     * @param array<string,mixed> $row
     * @return Type
     */
    public function map(array $row): Type
    {
        $type = new Type();
        $type->id = (int) $row['type_id'];
        $type->code = (string) $row['code'];
        $type->label = (string) ($row['label'] ?? $row['code']);
        $type->listed = (bool) ($row['is_listed'] ?? true);
        $type->sortOrder = (int) ($row['sort_order'] ?? 0);
        $type->attributes = $this->attributes((string) ($row['meta_xml'] ?? ''));

        return $type;
    }

    /**
     * The fields of the definition, in their order.
     *
     * @param string $xml
     * @return Attribute[]
     */
    private function attributes(string $xml): array
    {
        $previous = libxml_use_internal_errors(true);
        $config = simplexml_load_string($xml);
        libxml_use_internal_errors($previous);
        if ($config === false) {
            return [];
        }

        if (!isset($config->prototype)) {
            return [];
        }

        $attributes = [];
        foreach ($config->prototype->children() as $section) {
            foreach ($section->children() as $code => $node) {
                $attributes[] = $this->attribute((string) $code, $node);
            }
        }

        usort($attributes, static fn (Attribute $a, Attribute $b): int => $a->sortOrder <=> $b->sortOrder);

        return $attributes;
    }

    /**
     * One field.
     *
     * @param string $code
     * @param \SimpleXMLElement $node
     * @return Attribute
     */
    private function attribute(string $code, \SimpleXMLElement $node): Attribute
    {
        $attribute = new Attribute();
        $attribute->code = $code;
        $attribute->label = (string) $node->label;
        $attribute->group = (string) $node->group;
        $attribute->type = (string) $node->type ?: 'text';
        $attribute->sortOrder = (int) $node->sort_order;
        $attribute->required = (bool) (int) $node->frontend->is_required;
        $attribute->searchable = (bool) (int) $node->frontend->is_searcheable;
        $attribute->default = (string) $node->default;
        if (isset($node->options)) {
            foreach ($node->options->children() as $option => $label) {
                $attribute->options[(string) $option] = (string) $label;
            }
        }

        return $attribute;
    }
}
