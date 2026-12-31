<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Api;

/**
 * The requisition lists of the signed in customer.
 */
interface MyListsInterface
{
    /**
     * Get lists.
     *
     * @param int $customerId
     * @return mixed[]
     */
    public function getLists(int $customerId): array;

    /**
     * Create the my lists interface.
     *
     * @param int $customerId
     * @param string $name
     * @param string $description
     * @return int
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function create(int $customerId, string $name, string $description = ''): int;

    /**
     * Add sku.
     *
     * @param int $customerId
     * @param int $listId
     * @param string $sku
     * @param float $qty
     * @return bool
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function addSku(int $customerId, int $listId, string $sku, float $qty): bool;
}
