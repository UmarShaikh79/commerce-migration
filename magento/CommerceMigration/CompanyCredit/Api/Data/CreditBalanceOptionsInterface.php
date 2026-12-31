<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Api\Data;

/**
 * Extra details of a balance operation.
 */
interface CreditBalanceOptionsInterface
{
    /**
     * Purchase order.
     *
     * @return string|null
     */
    public function getPurchaseOrder();

    /**
     * Set purchase order.
     *
     * @param string $value
     * @return $this
     */
    public function setPurchaseOrder($value);

    /**
     * Custom reference number.
     *
     * @return string|null
     */
    public function getCustomReferenceNumber();

    /**
     * Set custom reference number.
     *
     * @param string $value
     * @return $this
     */
    public function setCustomReferenceNumber($value);

    /**
     * Order increment.
     *
     * @return string|null
     */
    public function getOrderIncrement();

    /**
     * Set order increment.
     *
     * @param string $value
     * @return $this
     */
    public function setOrderIncrement($value);

    /**
     * Currency display.
     *
     * @return string|null
     */
    public function getCurrencyDisplay();

    /**
     * Set currency display.
     *
     * @param string $value
     * @return $this
     */
    public function setCurrencyDisplay($value);

    /**
     * Currency base.
     *
     * @return string|null
     */
    public function getCurrencyBase();

    /**
     * Set currency base.
     *
     * @param string $value
     * @return $this
     */
    public function setCurrencyBase($value);
}
