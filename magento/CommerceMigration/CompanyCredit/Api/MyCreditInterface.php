<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Api;

/**
 * The credit of the company of the signed in customer.
 */
interface MyCreditInterface
{
    /**
     * Get the my credit interface.
     *
     * @param int $customerId
     * @return \CommerceMigration\CompanyCredit\Api\Data\BalanceInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function get(int $customerId): \CommerceMigration\CompanyCredit\Api\Data\BalanceInterface;
}
