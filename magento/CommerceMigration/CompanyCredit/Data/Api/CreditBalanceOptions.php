<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Data\Api;

use Magento\Framework\DataObject;
use CommerceMigration\CompanyCredit\Api\Data\CreditBalanceOptionsInterface;

/**
 * Extra details of a balance operation.
 */
class CreditBalanceOptions extends DataObject implements CreditBalanceOptionsInterface
{
    /**
     * @inheritdoc
     */
    public function getPurchaseOrder()
    {
        $value = $this->getData('purchase_order');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function setPurchaseOrder($value)
    {
        return $this->setData('purchase_order', $value);
    }

    /**
     * @inheritdoc
     */
    public function getCustomReferenceNumber()
    {
        $value = $this->getData('custom_reference_number');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function setCustomReferenceNumber($value)
    {
        return $this->setData('custom_reference_number', $value);
    }

    /**
     * @inheritdoc
     */
    public function getOrderIncrement()
    {
        $value = $this->getData('order_increment');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function setOrderIncrement($value)
    {
        return $this->setData('order_increment', $value);
    }

    /**
     * @inheritdoc
     */
    public function getCurrencyDisplay()
    {
        $value = $this->getData('currency_display');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function setCurrencyDisplay($value)
    {
        return $this->setData('currency_display', $value);
    }

    /**
     * @inheritdoc
     */
    public function getCurrencyBase()
    {
        $value = $this->getData('currency_base');

        return $value === null ? null : (string) $value;
    }

    /**
     * @inheritdoc
     */
    public function setCurrencyBase($value)
    {
        return $this->setData('currency_base', $value);
    }
}
