<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Api\Data;

/**
 * A company as the API sends and takes it.
 */
interface CompanyRecordInterface
{
    /**
     * Get id.
     *
     * @return int|null
     */
    public function getId();

    /**
     * Set id.
     *
     * @param int $value
     * @return $this
     */
    public function setId($value);

    /**
     * Get status.
     *
     * @return int|null
     */
    public function getStatus();

    /**
     * Set status.
     *
     * @param int $value
     * @return $this
     */
    public function setStatus($value);

    /**
     * Get company name.
     *
     * @return string|null
     */
    public function getCompanyName();

    /**
     * Set company name.
     *
     * @param string $value
     * @return $this
     */
    public function setCompanyName($value);

    /**
     * Get legal name.
     *
     * @return string|null
     */
    public function getLegalName();

    /**
     * Set legal name.
     *
     * @param string $value
     * @return $this
     */
    public function setLegalName($value);

    /**
     * Get company email.
     *
     * @return string|null
     */
    public function getCompanyEmail();

    /**
     * Set company email.
     *
     * @param string $value
     * @return $this
     */
    public function setCompanyEmail($value);

    /**
     * Get vat tax id.
     *
     * @return string|null
     */
    public function getVatTaxId();

    /**
     * Set vat tax id.
     *
     * @param string $value
     * @return $this
     */
    public function setVatTaxId($value);

    /**
     * Get reseller id.
     *
     * @return string|null
     */
    public function getResellerId();

    /**
     * Set reseller id.
     *
     * @param string $value
     * @return $this
     */
    public function setResellerId($value);

    /**
     * Get comment.
     *
     * @return string|null
     */
    public function getComment();

    /**
     * Set comment.
     *
     * @param string $value
     * @return $this
     */
    public function setComment($value);

    /**
     * Get street.
     *
     * @return string[]|null
     */
    public function getStreet();

    /**
     * Set street.
     *
     * @param string[] $value
     * @return $this
     */
    public function setStreet($value);

    /**
     * Get city.
     *
     * @return string|null
     */
    public function getCity();

    /**
     * Set city.
     *
     * @param string $value
     * @return $this
     */
    public function setCity($value);

    /**
     * Get country id.
     *
     * @return string|null
     */
    public function getCountryId();

    /**
     * Set country id.
     *
     * @param string $value
     * @return $this
     */
    public function setCountryId($value);

    /**
     * Get region.
     *
     * @return string|null
     */
    public function getRegion();

    /**
     * Set region.
     *
     * @param string $value
     * @return $this
     */
    public function setRegion($value);

    /**
     * Get region id.
     *
     * @return int|null
     */
    public function getRegionId();

    /**
     * Set region id.
     *
     * @param int $value
     * @return $this
     */
    public function setRegionId($value);

    /**
     * Get postcode.
     *
     * @return string|null
     */
    public function getPostcode();

    /**
     * Set postcode.
     *
     * @param string $value
     * @return $this
     */
    public function setPostcode($value);

    /**
     * Get telephone.
     *
     * @return string|null
     */
    public function getTelephone();

    /**
     * Set telephone.
     *
     * @param string $value
     * @return $this
     */
    public function setTelephone($value);

    /**
     * Get customer group id.
     *
     * @return int|null
     */
    public function getCustomerGroupId();

    /**
     * Set customer group id.
     *
     * @param int $value
     * @return $this
     */
    public function setCustomerGroupId($value);

    /**
     * Get sales representative id.
     *
     * @return int|null
     */
    public function getSalesRepresentativeId();

    /**
     * Set sales representative id.
     *
     * @param int $value
     * @return $this
     */
    public function setSalesRepresentativeId($value);

    /**
     * Get super user id.
     *
     * @return int|null
     */
    public function getSuperUserId();

    /**
     * Set super user id.
     *
     * @param int $value
     * @return $this
     */
    public function setSuperUserId($value);

    /**
     * Get reject reason.
     *
     * @return string|null
     */
    public function getRejectReason();

    /**
     * Set reject reason.
     *
     * @param string $value
     * @return $this
     */
    public function setRejectReason($value);

    /**
     * Get rejected at.
     *
     * @return string|null
     */
    public function getRejectedAt();

    /**
     * Set rejected at.
     *
     * @param string $value
     * @return $this
     */
    public function setRejectedAt($value);
}
