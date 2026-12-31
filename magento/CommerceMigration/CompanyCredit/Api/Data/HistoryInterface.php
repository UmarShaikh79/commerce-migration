<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Api\Data;

/**
 * One credit history entry.
 */
interface HistoryInterface
{
    /**
     * Id.
     *
     * @return int|null
     */
    public function getId();

    /**
     * Company credit id.
     *
     * @return int|null
     */
    public function getCompanyCreditId();

    /**
     * User id.
     *
     * @return int|null
     */
    public function getUserId();

    /**
     * User type.
     *
     * @return int|null
     */
    public function getUserType();

    /**
     * Currency credit.
     *
     * @return string|null
     */
    public function getCurrencyCredit();

    /**
     * Currency operation.
     *
     * @return string|null
     */
    public function getCurrencyOperation();

    /**
     * Rate.
     *
     * @return float|null
     */
    public function getRate();

    /**
     * Rate credit.
     *
     * @return float|null
     */
    public function getRateCredit();

    /**
     * Amount.
     *
     * @return float|null
     */
    public function getAmount();

    /**
     * Balance.
     *
     * @return float|null
     */
    public function getBalance();

    /**
     * Credit limit.
     *
     * @return float|null
     */
    public function getCreditLimit();

    /**
     * Available limit.
     *
     * @return float|null
     */
    public function getAvailableLimit();

    /**
     * Type.
     *
     * @return int|null
     */
    public function getType();

    /**
     * Datetime.
     *
     * @return string|null
     */
    public function getDatetime();

    /**
     * Purchase order.
     *
     * @return string|null
     */
    public function getPurchaseOrder();

    /**
     * Custom reference number.
     *
     * @return string|null
     */
    public function getCustomReferenceNumber();

    /**
     * Comment.
     *
     * @return string|null
     */
    public function getComment();
}
