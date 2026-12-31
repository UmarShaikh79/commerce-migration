<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Api;

/**
 * Purchase orders of the company of the signed in customer.
 */
interface MyPurchaseOrdersInterface
{
    /**
     * Get orders.
     *
     * @param int $customerId
     * @return mixed[]
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function getOrders(int $customerId): array;

    /**
     * Approve the my purchase orders interface.
     *
     * @param int $customerId
     * @param int $entityId
     * @return bool
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function approve(int $customerId, int $entityId): bool;

    /**
     * Reject the my purchase orders interface.
     *
     * @param int $customerId
     * @param int $entityId
     * @return bool
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function reject(int $customerId, int $entityId): bool;
}
