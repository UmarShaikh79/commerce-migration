<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Ui\DataProvider\Product\Modifier;

use CommerceMigration\GiftCard\Model\Source\CardType;
use Magento\Catalog\Model\Locator\LocatorInterface;
use Magento\Catalog\Ui\DataProvider\Product\Form\Modifier\AbstractModifier;
use Magento\Framework\Stdlib\ArrayManager;
use Magento\Store\Model\System\Store;

/**
 * The gift card fields of the product form: a row for each amount and switches for yes or no values.
 */
class GiftCard extends AbstractModifier
{
    private const AMOUNTS = 'giftcard_amounts';
    private const SWITCHES = ['is_redeemable', 'allow_message'];
    private const HIDDEN = ['email_template', 'use_config_email_template'];
    private const MOVED = [
        'is_redeemable',
        'use_config_is_redeemable',
        'lifetime',
        'use_config_lifetime',
        'allow_message',
        'use_config_allow_message',
    ];

    /** @var LocatorInterface */
    private LocatorInterface $locator;

    /** @var ArrayManager */
    private ArrayManager $arrays;

    /** @var Store */
    private Store $stores;

    /**
     * Constructor.
     *
     * @param LocatorInterface $locator
     * @param ArrayManager $arrays
     * @param Store $stores
     */
    public function __construct(LocatorInterface $locator, ArrayManager $arrays, Store $stores)
    {
        $this->locator = $locator;
        $this->arrays = $arrays;
        $this->stores = $stores;
    }

    /**
     * Modify data.
     *
     * @param array $data
     * @return array
     */
    public function modifyData(array $data)
    {
        $product = $this->locator->getProduct();
        if ($product->getTypeId() !== 'giftcard') {
            return $data;
        }

        $values = &$data[$product->getId()][self::DATA_SOURCE_DEFAULT];
        $values[self::AMOUNTS] = array_values((array) $product->getData(self::AMOUNTS));
        $values['giftcard_type'] = (string) ($product->getData('giftcard_type') ?? CardType::VIRTUAL);
        foreach (self::SWITCHES as $code) {
            $this->defaults($values, $code, $product->getData('use_config_' . $code), '1');
        }

        $this->defaults($values, 'lifetime', $product->getData('use_config_lifetime'), '0');

        return $data;
    }

    /**
     * Modify meta.
     *
     * @param array $meta
     * @return array
     */
    public function modifyMeta(array $meta)
    {
        if ($this->locator->getProduct()->getTypeId() !== 'giftcard') {
            return $meta;
        }

        $meta = $this->amountRows($meta);
        foreach (array_merge(self::SWITCHES, ['lifetime']) as $code) {
            $meta = $this->useConfig($meta, $code);
        }

        foreach (self::HIDDEN as $code) {
            $path = $this->arrays->findPath($code, $meta, null, 'children');
            if ($path !== null) {
                $meta = $this->arrays->merge($path . '/arguments/data/config', $meta, ['visible' => false]);
            }
        }

        return $this->moveBesideAmounts($meta);
    }

    /**
     * The settings sit in the price group, which Magento hides in the advanced pricing window.
     *
     * @param array $meta
     * @return array
     */
    private function moveBesideAmounts(array $meta): array
    {
        $anchor = $this->arrays->findPath('container_' . self::AMOUNTS, $meta, null, 'children');
        if ($anchor === null) {
            return $meta;
        }

        $siblings = substr($anchor, 0, (int) strrpos($anchor, '/'));
        $order = (int) $this->arrays->get($anchor . '/arguments/data/config/sortOrder', $meta, 0);
        foreach (self::MOVED as $code) {
            $path = $this->arrays->findPath('container_' . $code, $meta, null, 'children');
            if ($path === null) {
                continue;
            }

            $target = $siblings . '/container_' . $code;
            $meta = $path === $target ? $meta : $this->arrays->move($path, $target, $meta);
            $meta = $this->arrays->merge($target . '/arguments/data/config', $meta, ['sortOrder' => ++$order]);
        }

        return $meta;
    }

    /**
     * Defaults the gift card.
     *
     * @param array $values
     * @param string $code
     * @param mixed $useConfig
     * @param string $fallback
     * @return void
     */
    private function defaults(array &$values, string $code, $useConfig, string $fallback): void
    {
        $values['use_config_' . $code] = (string) ($useConfig ?? '1');
        $values[$code] = (string) ($values[$code] ?? $fallback);
    }

    /**
     * Use config.
     *
     * @param array $meta
     * @param string $code
     * @return array
     */
    private function useConfig(array $meta, string $code): array
    {
        $path = $this->arrays->findPath($code, $meta, null, 'children');
        $flag = $this->arrays->findPath('use_config_' . $code, $meta, null, 'children');
        if ($path === null) {
            return $meta;
        }

        if ($flag === null) {
            return $meta;
        }

        $switch = ['dataType' => 'boolean', 'formElement' => 'checkbox', 'valueMap' => ['true' => '1', 'false' => '0']];
        if (in_array($code, self::SWITCHES, true)) {
            $meta = $this->arrays->merge($path . '/arguments/data/config', $meta, $switch + ['prefer' => 'toggle']);
        }

        return $this->arrays->merge($flag . '/arguments/data/config', $meta, $switch + [
            'description' => __('Use the store setting'),
            'label' => ' ',
        ]);
    }

    /**
     * Amount rows.
     *
     * @param array $meta
     * @return array
     */
    private function amountRows(array $meta): array
    {
        $path = $this->arrays->findPath(self::AMOUNTS, $meta, null, 'children');
        if ($path === null) {
            return $meta;
        }

        return $this->arrays->set($path, $meta, [
            'arguments' => ['data' => ['config' => [
                'componentType' => 'dynamicRows',
                'label' => __('Amounts'),
                'recordTemplate' => 'record',
                'dataScope' => '',
                'addButtonLabel' => __('Add Amount'),
                'sortOrder' => 20,
            ]]],
            'children' => ['record' => [
                'arguments' => ['data' => ['config' => [
                    'componentType' => 'container',
                    'isTemplate' => true,
                    'is_collection' => true,
                    'component' => 'Magento_Ui/js/dynamic-rows/record',
                    'dataScope' => '',
                ]]],
                'children' => [
                    'website_id' => $this->field('select', 'number', __('Website'), 'website_id', [
                        'options' => $this->websites(),
                        'value' => '0',
                    ]),
                    'value' => $this->field('input', 'number', __('Amount'), 'value', [
                        'validation' => ['validate-greater-than-zero' => true, 'required-entry' => true],
                    ]),
                    'actionDelete' => ['arguments' => ['data' => ['config' => [
                        'componentType' => 'actionDelete',
                        'dataType' => 'text',
                        'label' => '',
                    ]]]],
                ],
            ]],
        ]);
    }

    /**
     * Field the gift card.
     *
     * @param string $element
     * @param string $type
     * @param \Magento\Framework\Phrase $label
     * @param string $scope
     * @param array $extra
     * @return array
     */
    private function field(string $element, string $type, $label, string $scope, array $extra): array
    {
        return ['arguments' => ['data' => ['config' => $extra + [
            'componentType' => 'field',
            'formElement' => $element,
            'dataType' => $type,
            'label' => $label,
            'dataScope' => $scope,
        ]]]];
    }

    /**
     * Websites the gift card.
     *
     * @return array<int, array<string, mixed>>
     */
    private function websites(): array
    {
        $options = [['value' => '0', 'label' => __('All Websites')]];
        foreach ($this->stores->getWebsiteCollection() as $website) {
            $options[] = ['value' => (string) $website->getId(), 'label' => $website->getName()];
        }

        return $options;
    }
}
