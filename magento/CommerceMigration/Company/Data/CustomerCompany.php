<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Data;

use CommerceMigration\Company\Api\Data\CustomerCompanyInterface;
use Magento\Framework\DataObject;

/**
 * A customer as a company user.
 */
class CustomerCompany extends DataObject implements CustomerCompanyInterface
{
    /**
     * @inheritdoc
     */
    public function getCustomerId()
    {
        return $this->getData('customer_id');
    }

    /**
     * @inheritdoc
     */
    public function setCustomerId($value)
    {
        return $this->setData('customer_id', $value);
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
    public function getJobTitle()
    {
        return $this->getData('job_title');
    }

    /**
     * @inheritdoc
     */
    public function setJobTitle($value)
    {
        return $this->setData('job_title', $value);
    }

    /**
     * @inheritdoc
     */
    public function getStatus()
    {
        return $this->getData('status');
    }

    /**
     * @inheritdoc
     */
    public function setStatus($value)
    {
        return $this->setData('status', $value);
    }

    /**
     * @inheritdoc
     */
    public function getTelephone()
    {
        return $this->getData('telephone');
    }

    /**
     * @inheritdoc
     */
    public function setTelephone($value)
    {
        return $this->setData('telephone', $value);
    }
}
