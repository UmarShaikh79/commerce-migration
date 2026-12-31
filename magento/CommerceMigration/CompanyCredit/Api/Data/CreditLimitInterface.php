<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Api\Data;

/**
 * Credit account of a company, with the field names Commerce uses in its API.
 */
interface CreditLimitInterface
{
    /**
     * Id.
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
     * Company id.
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
     * Credit limit.
     *
     * @return float|null
     */
    public function getCreditLimit();

    /**
     * Set credit limit.
     *
     * @param float $value
     * @return $this
     */
    public function setCreditLimit($value);

    /**
     * Balance.
     *
     * @return float|null
     */
    public function getBalance();

    /**
     * Set balance.
     *
     * @param float $value
     * @return $this
     */
    public function setBalance($value);

    /**
     * Currency code.
     *
     * @return string|null
     */
    public function getCurrencyCode();

    /**
     * Set currency code.
     *
     * @param string $value
     * @return $this
     */
    public function setCurrencyCode($value);

    /**
     * Exceed limit.
     *
     * @return bool|null
     */
    public function getExceedLimit();

    /**
     * Set exceed limit.
     *
     * @param bool $value
     * @return $this
     */
    public function setExceedLimit($value);

    /**
     * Available limit.
     *
     * @return float|null
     */
    public function getAvailableLimit();

    /**
     * Set available limit.
     *
     * @param float $value
     * @return $this
     */
    public function setAvailableLimit($value);

    /**
     * Credit comment.
     *
     * @return string|null
     */
    public function getCreditComment();

    /**
     * Set credit comment.
     *
     * @param string $value
     * @return $this
     */
    public function setCreditComment($value);

    /**
     * Currency rate.
     *
     * @return float|null
     */
    public function getCurrencyRate();

    /**
     * Set currency rate.
     *
     * @param float $value
     * @return $this
     */
    public function setCurrencyRate($value);
}
