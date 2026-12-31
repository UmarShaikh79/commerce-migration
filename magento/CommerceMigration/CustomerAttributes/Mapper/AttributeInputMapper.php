<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Mapper;

use CommerceMigration\CustomerAttributes\Data\AttributeInput;
use CommerceMigration\CustomerAttributes\Data\AttributeSettings;
use CommerceMigration\CustomerAttributes\Model\AttributeTypes;

/**
 * Turns the admin request into data.
 */
class AttributeInputMapper
{
    /**
     * Map what the admin page sent.
     *
     * @param array $request
     * @return AttributeInput
     */
    public function map(array $request): AttributeInput
    {
        $forms = is_array($request['forms'] ?? null) ? $request['forms'] : [];
        $options = preg_split('/\R/', (string) ($request['options'] ?? '')) ?: [];

        return new AttributeInput(
            (int) ($request['attribute_id'] ?? 0),
            (string) ($request['entity'] ?? ''),
            strtolower(trim((string) ($request['code'] ?? ''))),
            $this->clean($request['label'] ?? ''),
            (string) ($request['input'] ?? ''),
            !empty($request['required']),
            !empty($request['visible']),
            (int) ($request['sort_order'] ?? 0),
            array_values(array_map('strval', $forms)),
            array_values(array_filter(array_map('trim', $options), 'strlen')),
            array_values(array_filter(array_map('intval', (array) ($request['remove_options'] ?? [])))),
            $this->rules($request),
            $this->settings($request)
        );
    }

    /**
     * The checks a value must pass.
     *
     * @param array $request
     * @return array
     */
    private function rules(array $request): array
    {
        $rules = [];
        $check = (string) ($request['input_validation'] ?? '');
        if (in_array($check, AttributeTypes::CHECKS, true)) {
            $rules['input_validation'] = $check;
        }

        // The last name is spelled as the stored rules and the form reader spell it.
        $numbers = ['min_text_length', 'max_text_length', 'max_file_size', 'max_image_width', 'max_image_heght'];
        foreach ($numbers as $name) {
            if ((int) ($request[$name] ?? 0) > 0) {
                $rules[$name] = (int) $request[$name];
            }
        }

        foreach (['date_range_min', 'date_range_max'] as $name) {
            $time = strtotime((string) ($request[$name] ?? '') . ' UTC');
            if (empty($request[$name])) {
                continue;
            }

            if ($time === false) {
                continue;
            }

            $rules[$name] = $time;
        }

        $extensions = array_filter(array_map('trim', explode(',', (string) ($request['file_extensions'] ?? ''))));
        if ($extensions) {
            $rules['file_extensions'] = strtolower(implode(',', $extensions));
        }

        return $rules;
    }

    /**
     * The other settings.
     *
     * @param array $request
     * @return AttributeSettings
     */
    private function settings(array $request): AttributeSettings
    {
        $grid = [];
        foreach (['is_used_in_grid', 'is_visible_in_grid', 'is_filterable_in_grid', 'is_searchable_in_grid'] as $flag) {
            $grid[$flag] = empty($request[$flag]) ? 0 : 1;
        }

        $optionLabels = [];
        foreach ((array) ($request['option_labels'] ?? []) as $optionId => $labels) {
            $optionLabels[(int) $optionId] = array_map([$this, 'clean'], (array) $labels);
        }

        $filter = (string) ($request['input_filter'] ?? '');

        return new AttributeSettings([
            'multiline_count' => (int) ($request['multiline_count'] ?? 0),
            'default_value' => $this->clean($request['default_value'] ?? ''),
            'input_filter' => in_array($filter, AttributeTypes::FILTERS, true) ? $filter : '',
            'store_labels' => array_map([$this, 'clean'], (array) ($request['store_labels'] ?? [])),
            'option_labels' => $optionLabels,
            'option_order' => array_map('intval', (array) ($request['option_order'] ?? [])),
            'default_options' => isset($request['default_options_shown'])
                ? array_values(array_filter(array_map('intval', (array) ($request['default_options'] ?? []))))
                : null,
            'grid' => $grid,
            'website' => (int) ($request['website'] ?? 0),
        ]);
    }

    /**
     * A label without tags.
     *
     * @param mixed $value
     * @return string
     */
    private function clean($value): string
    {
        // phpcs:ignore Magento2.Functions.DiscouragedFunction
        return trim(strip_tags((string) $value));
    }
}
