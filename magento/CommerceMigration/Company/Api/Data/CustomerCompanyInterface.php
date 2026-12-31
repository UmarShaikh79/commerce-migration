<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Api\Data;

/**
 * A customer as a company user.
 */
interface CustomerCompanyInterface
{
    /**
     * Get customer id.
     *
     * @return int|null
     */
    public function getCustomerId();

    /**
     * Set customer id.
     *
     * @param int $value
     * @return $this
     */
    public function setCustomerId($value);

    /**
     * Get company id.
     *
     * @return int|null
     */
    public function getCompanyId();

    /**
     * Set company id.
     *
     * @param int $value
     * @return $this
     */
    public function setCompanyId($value);

    /**
     * Get job title.
     *
     * @return string|null
     */
    public function getJobTitle();

    /**
     * Set job title.
     *
     * @param string $value
     * @return $this
     */
    public function setJobTitle($value);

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
}
