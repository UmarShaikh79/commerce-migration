<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Block\Adminhtml\Order;

use CommerceMigration\CustomerAttributes\Model\ResourceModel\AttributeList;
use CommerceMigration\CustomerAttributes\Model\ResourceModel\SalesValue;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Eav\Model\Config;
use Magento\Framework\Registry;

/**
 * The values kept on an order and its addresses.
 */
class Values extends Template
{
    /** @var Config */
    private Config $eavConfig;

    /** @var \CommerceMigration\CustomerAttributes\Model\ResourceModel\SalesValue */
    private SalesValue $values;

    /** @var \CommerceMigration\CustomerAttributes\Model\ResourceModel\AttributeList */
    private AttributeList $attributes;

    /** @var \Magento\Framework\Registry */
    private Registry $registry;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param SalesValue $values
     * @param Registry $registry
     * @param AttributeList $attributes
     * @param Config $eavConfig
     * @param array $data
     */
    public function __construct(
        Context $context,
        SalesValue $values,
        Registry $registry,
        AttributeList $attributes,
        Config $eavConfig,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->values = $values;
        $this->registry = $registry;
        $this->attributes = $attributes;
        $this->eavConfig = $eavConfig;
    }

    /**
     * Label to value.
     *
     * @return array
     */
    public function getValues(): array
    {
        $order = $this->registry->registry('current_order');
        if ($order === null) {
            return [];
        }

        $values = $this->values->load('order', (int) $order->getEntityId());
        foreach ($order->getAddresses() ?? [] as $address) {
            $values += $this->values->load('order_address', (int) $address->getEntityId());
        }

        return $values;
    }

    /**
     * The attribute's label for a column of the order tables, or the column name when the attribute is gone.
     *
     * @param string $column
     * @return string
     */
    public function getTitle(string $column): string
    {
        $code = preg_replace('/^customer_/', '', $column);
        foreach ($this->attributes->all() as $attribute) {
            if ($attribute['attribute_code'] !== $code) {
                continue;
            }

            if ($attribute['frontend_label'] === null) {
                continue;
            }

            return (string) $attribute['frontend_label'];
        }

        return ucwords(str_replace('_', ' ', $code));
    }

    /**
     * The value as people read it: option labels instead of their ids.
     *
     * @param string $column
     * @param string $value
     * @return string
     */
    public function getDisplayValue(string $column, string $value): string
    {
        $codes = ['customer' => preg_replace('/^customer_/', '', $column), 'customer_address' => $column];
        foreach ($codes as $entity => $code) {
            $attribute = $this->eavConfig->getAttribute($entity, $code);
            $chosen = in_array($attribute->getFrontendInput(), ['select', 'multiselect', 'boolean'], true);
            if (!$attribute->getId()) {
                continue;
            }

            if (!$chosen) {
                continue;
            }

            $labels = [];
            foreach (explode(',', $value) as $one) {
                $labels[] = (string) $attribute->getSource()->getOptionText($one);
            }

            return implode(', ', array_filter($labels, 'strlen'));
        }

        return $value;
    }
}
