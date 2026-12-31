<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Service;

use CommerceMigration\CustomerAttributes\Model\AttributeTypes;
use Magento\Checkout\Block\Checkout\AttributeMerger;
use Magento\Customer\Model\AttributeMetadataDataProvider;
use Magento\Framework\UrlInterface;
use Magento\Ui\Component\Form\AttributeMapper;

/**
 * The custom address fields of the shipping and billing forms of checkout.
 */
class CheckoutLayout
{
    /** @var AttributeMetadataDataProvider */
    private AttributeMetadataDataProvider $metadata;

    /** @var AttributeMapper */
    private AttributeMapper $mapper;

    /** @var AttributeMerger */
    private AttributeMerger $merger;

    /** @var UrlInterface */
    private UrlInterface $url;

    /**
     * Constructor.
     *
     * @param AttributeMetadataDataProvider $metadata
     * @param AttributeMapper $mapper
     * @param AttributeMerger $merger
     * @param UrlInterface $url
     */
    public function __construct(
        AttributeMetadataDataProvider $metadata,
        AttributeMapper $mapper,
        AttributeMerger $merger,
        UrlInterface $url
    ) {
        $this->metadata = $metadata;
        $this->mapper = $mapper;
        $this->merger = $merger;
        $this->url = $url;
    }

    /**
     * Add the fields wherever checkout asks for an address.
     *
     * @param array $layout
     * @return array
     */
    public function add(array $layout): array
    {
        $elements = $this->elements();
        if (!$elements) {
            return $layout;
        }

        if (!isset($layout['components']['checkout']['children']['steps']['children'])) {
            return $layout;
        }

        $steps = &$layout['components']['checkout']['children']['steps']['children'];
        $shipping = &$steps['shipping-step']['children']['shippingAddress']['children'];
        if (isset($shipping['shipping-address-fieldset']['children'])) {
            $fields = &$shipping['shipping-address-fieldset']['children'];
            $fields = $this->merge($elements, 'shippingAddress', $fields);
        }

        $payment = &$steps['billing-step']['children']['payment']['children'];
        foreach ($payment['payments-list']['children'] ?? [] as $name => $renderer) {
            if (!isset($renderer['children']['form-fields']['children'], $renderer['dataScopePrefix'])) {
                continue;
            }

            $payment['payments-list']['children'][$name]['children']['form-fields']['children'] = $this->merge(
                $elements,
                $renderer['dataScopePrefix'],
                $renderer['children']['form-fields']['children']
            );
        }

        if (isset($payment['afterMethods']['children']['billing-address-form']['children']['form-fields'])) {
            $form = &$payment['afterMethods']['children']['billing-address-form']['children']['form-fields'];
            $form['children'] = $this->merge($elements, 'billingAddressshared', $form['children'] ?? []);
        }

        return $layout;
    }

    /**
     * Merge the elements into one form.
     *
     * @param array $elements
     * @param string $scope
     * @param array $fields
     * @return array
     */
    private function merge(array $elements, string $scope, array $fields): array
    {
        $merged = $this->merger->merge($elements, 'checkoutProvider', $scope . '.custom_attributes', $fields);
        foreach ($elements as $code => $element) {
            if (!in_array($element['formElement'] ?? '', ['file', 'image'], true)) {
                continue;
            }

            if (!isset($merged[$code])) {
                continue;
            }

            $merged[$code] = $this->uploader($code, $merged[$code]);
        }

        return $merged;
    }

    /**
     * A file field uploads as soon as the file is chosen.
     *
     * @param string $code
     * @param array $field
     * @return array
     */
    private function uploader(string $code, array $field): array
    {
        $field['component'] = 'CommerceMigration_CustomerAttributes/js/uploader';
        $field['config']['template'] = 'ui/form/element/uploader/uploader';
        $field['config']['elementTmpl'] = 'ui/form/element/uploader/uploader';
        $field['config']['uploaderConfig'] = ['url' => $this->url->getUrl('customer/address_file/upload')];
        $field['config']['paramName'] = 'custom_attributes[' . $code . ']';

        return $field;
    }

    /**
     * The custom attributes of the checkout address form.
     *
     * @return array<string, array>
     */
    private function elements(): array
    {
        $elements = [];
        $attributes = $this->metadata->loadAttributesCollection(AttributeTypes::ADDRESS, 'customer_register_address');
        foreach ($attributes as $attribute) {
            if (!$attribute->getIsUserDefined()) {
                continue;
            }

            if (!$attribute->getIsVisible()) {
                continue;
            }

            $code = $attribute->getAttributeCode();
            $elements[$code] = $this->mapper->map($attribute);
            if (isset($elements[$code]['label'])) {
                $elements[$code]['label'] = __($elements[$code]['label']);
            }
        }

        return $elements;
    }
}
