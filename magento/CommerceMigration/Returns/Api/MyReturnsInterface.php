<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Api;

/**
 * The returns of the signed in customer.
 */
interface MyReturnsInterface
{
    /**
     * Get returns.
     *
     * @param int $customerId
     * @return mixed[]
     */
    public function getReturns(int $customerId): array;
}
