<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Api;

/**
 * Use of reward points on the cart of a signed in customer.
 */
interface CartPaymentInterface
{
    /**
     * Pay with it on this cart.
     *
     * @param int $cartId
     * @return bool
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function apply(int $cartId): bool;

    /**
     * Stop paying with it.
     *
     * @param int $cartId
     * @return bool
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function remove(int $cartId): bool;
}
