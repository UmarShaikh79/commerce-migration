<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Api;

/**
 * The company of the signed in customer.
 */
interface MyCompanyInterface
{
    /**
     * Get company.
     *
     * @param int $customerId
     * @return mixed[]
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getCompany(int $customerId): array;

    /**
     * Get users.
     *
     * @param int $customerId
     * @return mixed[]
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getUsers(int $customerId): array;
}
