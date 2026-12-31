<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Api;

/**
 * Balance operations over the API.
 */
interface CreditBalanceManagementInterface
{
    /**
     * Add to the balance.
     *
     * @param int $creditId
     * @param float $value
     * @param string $currency
     * @param int $operationType
     * @param string $comment
     * @param \CommerceMigration\CompanyCredit\Api\Data\CreditBalanceOptionsInterface|null $options
     * @return bool
     */
    public function increase(
        $creditId,
        $value,
        $currency,
        $operationType,
        $comment = '',
        \CommerceMigration\CompanyCredit\Api\Data\CreditBalanceOptionsInterface $options = null
    );

    /**
     * Take from the balance.
     *
     * @param int $creditId
     * @param float $value
     * @param string $currency
     * @param int $operationType
     * @param string $comment
     * @param \CommerceMigration\CompanyCredit\Api\Data\CreditBalanceOptionsInterface|null $options
     * @return bool
     */
    public function decrease(
        $creditId,
        $value,
        $currency,
        $operationType,
        $comment = '',
        \CommerceMigration\CompanyCredit\Api\Data\CreditBalanceOptionsInterface $options = null
    );
}
