<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Model\Condition;

use CommerceMigration\CustomerSegments\Model\ConditionTypes;
use Magento\Customer\Model\Customer;
use Magento\Eav\Model\Config;

/**
 * The conditions an administrator can add, grouped.
 */
class Menu
{
    /** @var Config */
    private Config $eavConfig;

    /**
     * Constructor.
     *
     * @param Config $eavConfig
     */
    public function __construct(Config $eavConfig)
    {
        $this->eavConfig = $eavConfig;
    }

    /**
     * Attributes of an entity marked for use in segments, code to label.
     *
     * @param string $entity
     * @return array<string, string>
     */
    public function attributes(string $entity): array
    {
        $attributes = [];
        foreach ($this->eavConfig->getEntityAttributes($entity) as $attribute) {
            $binary = in_array($attribute->getFrontendInput(), ['file', 'image'], true);
            if ($binary) {
                continue;
            }

            if (!$attribute->getData('is_used_for_customer_segment')) {
                continue;
            }

            if (!$attribute->getFrontendLabel()) {
                continue;
            }

            $attributes[$attribute->getAttributeCode()] = (string) $attribute->getFrontendLabel();
        }

        asort($attributes);

        return $attributes;
    }

    /**
     * Grouped menu entries.
     *
     * @return array
     */
    public function get(): array
    {
        $customer = [];
        $prefix = ConditionTypes::PREFIX . 'Customer\\Attributes';
        foreach ($this->attributes(Customer::ENTITY) as $code => $label) {
            $customer[] = ['value' => $prefix . '|' . $code, 'label' => $label];
        }

        $customer[] = $this->one('Customer\\Newsletter', 'Newsletter Subscription');
        $customer[] = $this->one('Customer\\Storecredit', 'Store Credit');

        $list = 'Product\\Combine';

        return [
            $this->one('Combine', 'Conditions Combination'),
            $this->one('Customer\\Address', 'Customer Address'),
            ['label' => __('Customer'), 'value' => $customer],
            ['label' => __('Shopping Cart'), 'value' => [
                $this->one('Shoppingcart\\Amount', 'Shopping Cart Total'),
                $this->one('Shoppingcart\\Itemsquantity', 'Number of Cart Lines'),
                $this->one('Shoppingcart\\Productsquantity', 'Cart Quantity'),
            ]],
            ['label' => __('Products'), 'value' => [
                $this->one($list . '\\ListCombine', 'Product List'),
                $this->one($list . '\\History', 'Product History'),
            ]],
            ['label' => __('Sales'), 'value' => [
                $this->one('Order\\Address', 'Order Address'),
                $this->one('Sales\\Salesamount', 'Sales Amount'),
                $this->one('Sales\\Ordersnumber', 'Number of Orders'),
                $this->one('Sales\\Purchasedquantity', 'Purchased Quantity'),
            ]],
        ];
    }

    /**
     * One entry.
     *
     * @param string $type
     * @param string $label
     * @return array
     */
    private function one(string $type, string $label): array
    {
        return ['value' => ConditionTypes::PREFIX . $type, 'label' => __($label)];
    }
}
