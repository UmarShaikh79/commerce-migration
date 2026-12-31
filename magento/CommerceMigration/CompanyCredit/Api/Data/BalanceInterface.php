<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Api\Data;

/**
 * The credit of a company as the API gives it.
 */
interface BalanceInterface
{
    /**
     * Get credit limit.
     *
     * @return float
     */
    public function getCreditLimit(): float;

    /**
     * Get balance.
     *
     * @return float
     */
    public function getBalance(): float;

    /**
     * Get available credit.
     *
     * @return float
     */
    public function getAvailableCredit(): float;

    /**
     * Get currency code.
     *
     * @return string
     */
    public function getCurrencyCode(): string;
}
