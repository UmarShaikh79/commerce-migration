<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Model;

use CommerceMigration\PurchaseOrder\Api\MyPurchaseOrdersInterface;
use CommerceMigration\PurchaseOrder\Service\AccessService;
use CommerceMigration\PurchaseOrder\Service\DecisionService;

/**
 * The API side of purchase orders. A buyer sees their own, the administrator sees the company.
 */
class MyPurchaseOrders implements MyPurchaseOrdersInterface
{
    /** @var AccessService */
    private AccessService $access;

    /** @var \CommerceMigration\PurchaseOrder\Service\DecisionService */
    private DecisionService $decisions;

    /**
     * Constructor.
     *
     * @param AccessService $access
     * @param DecisionService $decisions
     */
    public function __construct(
        AccessService $access,
        DecisionService $decisions
    ) {
        $this->access = $access;
        $this->decisions = $decisions;
    }

    /**
     * @inheritdoc
     */
    public function getOrders(int $customerId): array
    {
        $list = [];
        foreach ($this->access->lists($customerId)['company'] as $order) {
            $list[] = [
                'id' => (int) $order['entity_id'],
                'number' => (string) $order['increment_id'],
                'status' => (string) $order['status'],
                'grand_total' => (float) $order['grand_total'],
            ];
        }

        return $list;
    }

    /**
     * @inheritdoc
     */
    public function approve(int $customerId, int $entityId): bool
    {
        $this->decisions->approve($entityId, $customerId);

        return true;
    }

    /**
     * @inheritdoc
     */
    public function reject(int $customerId, int $entityId): bool
    {
        $this->decisions->reject($entityId, $customerId);

        return true;
    }
}
