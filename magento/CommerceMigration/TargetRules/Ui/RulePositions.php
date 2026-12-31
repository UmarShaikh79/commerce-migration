<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Ui;

use Magento\Catalog\Ui\DataProvider\Product\Form\Modifier\AbstractModifier;

/**
 * The product's own position settings, in the related and up-sell part of the product form.
 */
class RulePositions extends AbstractModifier
{
    /**
     * Nothing to change in the data.
     *
     * @param array $data
     * @return array
     */
    public function modifyData(array $data)
    {
        return $data;
    }

    /**
     * Add the fields.
     *
     * @param array $meta
     * @return array
     */
    public function modifyMeta(array $meta)
    {
        if (!isset($meta['related'])) {
            return $meta;
        }

        $order = 100;
        foreach (['related' => __('Related'), 'upsell' => __('Up-sell')] as $type => $label) {
            $meta['related']['children'][$type . '_tgtr_position_behavior'] = $this->field(
                $type . '_tgtr_position_behavior',
                __('%1 Products Shown', $label),
                'select',
                $order++,
                [
                    ['value' => '', 'label' => __('Use Store Setting')],
                    ['value' => '0', 'label' => __('Both Selected and Rule-Based')],
                    ['value' => '1', 'label' => __('Selected Only')],
                    ['value' => '2', 'label' => __('Rule-Based Only')],
                ]
            );
            $meta['related']['children'][$type . '_tgtr_position_limit'] = $this->field(
                $type . '_tgtr_position_limit',
                __('%1 Rule Based Positions (empty uses the store setting)', $label),
                'input',
                $order++,
                []
            );
        }

        return $meta;
    }

    /**
     * One field.
     *
     * @param string $code
     * @param mixed $label
     * @param string $element
     * @param int $order
     * @param array $options
     * @return array
     */
    private function field(string $code, $label, string $element, int $order, array $options): array
    {
        $config = [
            'componentType' => 'field',
            'formElement' => $element,
            'dataType' => 'text',
            'label' => $label,
            'dataScope' => 'data.product.' . $code,
            'sortOrder' => $order,
        ];
        if ($options !== []) {
            $config['options'] = $options;
        }

        return ['arguments' => ['data' => ['config' => $config]]];
    }
}
