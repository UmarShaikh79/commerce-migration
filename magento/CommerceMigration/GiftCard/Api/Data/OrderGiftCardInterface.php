<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Api\Data;

/**
 * One gift card of an order, as the order API lists it.
 *
 * @api
 */
interface OrderGiftCardInterface
{
    /**
     * Get id.
     *
     * @return int
     */
    public function getId();

    /**
     * Get code.
     *
     * @return string
     */
    public function getCode();

    /**
     * Get amount.
     *
     * @return float
     */
    public function getAmount();

    /**
     * Get base amount.
     *
     * @return float
     */
    public function getBaseAmount();
}
