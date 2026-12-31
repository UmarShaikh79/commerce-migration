<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Data;

use CommerceMigration\Company\Api\Data\CompanyRecordInterface;
use Magento\Framework\DataObject;

/**
 * A company as the API sends and takes it.
 */
class CompanyRecord extends DataObject implements CompanyRecordInterface
{
    /**
     * @inheritdoc
     */
    public function getId()
    {
        return $this->getData('id');
    }

    /**
     * @inheritdoc
     */
    public function setId($value)
    {
        return $this->setData('id', $value);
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

    /**
     * @inheritdoc
     */
    public function getLegalName()
    {
        return $this->getData('legal_name');
    }

    /**
     * @inheritdoc
     */
    public function setLegalName($value)
    {
        return $this->setData('legal_name', $value);
    }

    /**
     * @inheritdoc
     */
    public function getCompanyEmail()
    {
        return $this->getData('company_email');
    }

    /**
     * @inheritdoc
     */
    public function setCompanyEmail($value)
    {
        return $this->setData('company_email', $value);
    }

    /**
     * @inheritdoc
     */
    public function getVatTaxId()
    {
        return $this->getData('vat_tax_id');
    }

    /**
     * @inheritdoc
     */
    public function setVatTaxId($value)
    {
        return $this->setData('vat_tax_id', $value);
    }

    /**
     * @inheritdoc
     */
    public function getResellerId()
    {
        return $this->getData('reseller_id');
    }

    /**
     * @inheritdoc
     */
    public function setResellerId($value)
    {
        return $this->setData('reseller_id', $value);
    }

    /**
     * @inheritdoc
     */
    public function getComment()
    {
        return $this->getData('comment');
    }

    /**
     * @inheritdoc
     */
    public function setComment($value)
    {
        return $this->setData('comment', $value);
    }

    /**
     * @inheritdoc
     */
    public function getStreet()
    {
        return $this->getData('street');
    }

    /**
     * @inheritdoc
     */
    public function setStreet($value)
    {
        return $this->setData('street', $value);
    }

    /**
     * @inheritdoc
     */
    public function getCity()
    {
        return $this->getData('city');
    }

    /**
     * @inheritdoc
     */
    public function setCity($value)
    {
        return $this->setData('city', $value);
    }

    /**
     * @inheritdoc
     */
    public function getCountryId()
    {
        return $this->getData('country_id');
    }

    /**
     * @inheritdoc
     */
    public function setCountryId($value)
    {
        return $this->setData('country_id', $value);
    }

    /**
     * @inheritdoc
     */
    public function getRegion()
    {
        return $this->getData('region');
    }

    /**
     * @inheritdoc
     */
    public function setRegion($value)
    {
        return $this->setData('region', $value);
    }

    /**
     * @inheritdoc
     */
    public function getRegionId()
    {
        return $this->getData('region_id');
    }

    /**
     * @inheritdoc
     */
    public function setRegionId($value)
    {
        return $this->setData('region_id', $value);
    }

    /**
     * @inheritdoc
     */
    public function getPostcode()
    {
        return $this->getData('postcode');
    }

    /**
     * @inheritdoc
     */
    public function setPostcode($value)
    {
        return $this->setData('postcode', $value);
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

    /**
     * @inheritdoc
     */
    public function getCustomerGroupId()
    {
        return $this->getData('customer_group_id');
    }

    /**
     * @inheritdoc
     */
    public function setCustomerGroupId($value)
    {
        return $this->setData('customer_group_id', $value);
    }

    /**
     * @inheritdoc
     */
    public function getSalesRepresentativeId()
    {
        return $this->getData('sales_representative_id');
    }

    /**
     * @inheritdoc
     */
    public function setSalesRepresentativeId($value)
    {
        return $this->setData('sales_representative_id', $value);
    }

    /**
     * @inheritdoc
     */
    public function getSuperUserId()
    {
        return $this->getData('super_user_id');
    }

    /**
     * @inheritdoc
     */
    public function setSuperUserId($value)
    {
        return $this->setData('super_user_id', $value);
    }

    /**
     * @inheritdoc
     */
    public function getRejectReason()
    {
        return $this->getData('reject_reason');
    }

    /**
     * @inheritdoc
     */
    public function setRejectReason($value)
    {
        return $this->setData('reject_reason', $value);
    }

    /**
     * @inheritdoc
     */
    public function getRejectedAt()
    {
        return $this->getData('rejected_at');
    }

    /**
     * @inheritdoc
     */
    public function setRejectedAt($value)
    {
        return $this->setData('rejected_at', $value);
    }
}
