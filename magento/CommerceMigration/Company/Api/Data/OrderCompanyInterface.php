<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Api\Data;

/**
 * The company an order was placed for.
 */
interface OrderCompanyInterface
{
    /**
     * Get order id.
     *
     * @return int|null
     */
    public function getOrderId();

    /**
     * Set order id.
     *
     * @param int $value
     * @return $this
     */
    public function setOrderId($value);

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
}
