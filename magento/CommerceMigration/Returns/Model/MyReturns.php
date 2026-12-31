<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model;

use CommerceMigration\Returns\Api\MyReturnsInterface;
use CommerceMigration\Returns\Model\ResourceModel\Returns;

/**
 * The API side of returns.
 */
class MyReturns implements MyReturnsInterface
{
    /** @var \CommerceMigration\Returns\Model\ResourceModel\Returns */
    private Returns $returns;

    /**
     * Constructor.
     *
     * @param Returns $returns
     */
    public function __construct(
        Returns $returns
    ) {
        $this->returns = $returns;
    }

    /**
     * @inheritdoc
     */
    public function getReturns(int $customerId): array
    {
        $list = [];
        foreach ($customerId === 0 ? [] : $this->returns->listed(['customer_id' => $customerId]) as $return) {
            $list[] = [
                'id' => (int) $return['entity_id'],
                'number' => (string) $return['increment_id'],
                'order_number' => (string) $return['order_increment_id'],
                'status' => (string) $return['status'],
            ];
        }

        return $list;
    }
}
