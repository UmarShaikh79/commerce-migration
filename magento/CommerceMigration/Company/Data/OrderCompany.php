<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Data;

use CommerceMigration\Company\Api\Data\OrderCompanyInterface;
use Magento\Framework\DataObject;

/**
 * The company an order was placed for.
 */
class OrderCompany extends DataObject implements OrderCompanyInterface
{
    /**
     * @inheritdoc
     */
    public function getOrderId()
    {
        return $this->getData('order_id');
    }

    /**
     * @inheritdoc
     */
    public function setOrderId($value)
    {
        return $this->setData('order_id', $value);
    }

    /**
     * @inheritdoc
     */
    public function getCompanyId()
    {
        return $this->getData('company_id');
    }

    /**
     * @inheritdoc
     */
    public function setCompanyId($value)
    {
        return $this->setData('company_id', $value);
    }

    /**
     * @inheritdoc
     */
    public function getCompanyName()
    {
        return $this->getData('company_name');
    }

    /**
     * @inheritdoc
     */
    public function setCompanyName($value)
    {
        return $this->setData('company_name', $value);
    }
}
