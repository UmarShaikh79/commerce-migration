<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Api\Data;

/**
 * A company account.
 */
interface CompanyInterface
{
    public const STATUS = 'status';
    public const COMPANY_NAME = 'company_name';
    public const LEGAL_NAME = 'legal_name';
    public const COMPANY_EMAIL = 'company_email';
    public const CUSTOMER_GROUP_ID = 'customer_group_id';
    public const SALES_REPRESENTATIVE_ID = 'sales_representative_id';
    public const SUPER_USER_ID = 'super_user_id';

    /**
     * Get id.
     *
     * @return mixed
     */
    public function getId();

    /**
     * Get status.
     *
     * @return int|null
     */
    public function getStatus(): ?int;

    /**
     * Set status.
     *
     * @param int $value
     * @return $this
     */
    public function setStatus(int $value): self;

    /**
     * Get company name.
     *
     * @return string|null
     */
    public function getCompanyName(): ?string;

    /**
     * Set company name.
     *
     * @param string $value
     * @return $this
     */
    public function setCompanyName(string $value): self;

    /**
     * Get legal name.
     *
     * @return string|null
     */
    public function getLegalName(): ?string;

    /**
     * Set legal name.
     *
     * @param string $value
     * @return $this
     */
    public function setLegalName(string $value): self;

    /**
     * Get company email.
     *
     * @return string|null
     */
    public function getCompanyEmail(): ?string;

    /**
     * Set company email.
     *
     * @param string $value
     * @return $this
     */
    public function setCompanyEmail(string $value): self;

    /**
     * Get customer group id.
     *
     * @return int|null
     */
    public function getCustomerGroupId(): ?int;

    /**
     * Set customer group id.
     *
     * @param int $value
     * @return $this
     */
    public function setCustomerGroupId(int $value): self;

    /**
     * Get sales representative id.
     *
     * @return int|null
     */
    public function getSalesRepresentativeId(): ?int;

    /**
     * Set sales representative id.
     *
     * @param int $value
     * @return $this
     */
    public function setSalesRepresentativeId(int $value): self;

    /**
     * Get administrator id.
     *
     * @return int|null
     */
    public function getAdministratorId(): ?int;

    /**
     * Set administrator id.
     *
     * @param int $value
     * @return $this
     */
    public function setAdministratorId(int $value): self;
}
