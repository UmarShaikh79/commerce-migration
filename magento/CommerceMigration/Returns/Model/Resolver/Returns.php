<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\Resolver;

use CommerceMigration\Returns\Model\GraphQl\Presenter;
use CommerceMigration\Returns\Model\GraphQl\Shopper;
use CommerceMigration\Returns\Model\ResourceModel\Returns as Store;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Sales\Api\Data\OrderInterface;

/**
 * The customer's returns, or those of one order.
 */
class Returns implements ResolverInterface
{
    private Shopper $shopper;

    private Presenter $presenter;

    private Store $returns;

    public function __construct(Shopper $shopper, Presenter $presenter, Store $returns)
    {
        $this->shopper = $shopper;
        $this->presenter = $presenter;
        $this->returns = $returns;
    }

    /**
     * @inheritdoc
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $where = ['customer_id' => $this->shopper->id($context)];
        // under Customer the model is the customer, under CustomerOrder it is the order
        if (($value['model'] ?? null) instanceof OrderInterface) {
            $where['order_id'] = (int) $value['model']->getEntityId();
        }

        $size = (int) ($args['pageSize'] ?? 20);
        $page = (int) ($args['currentPage'] ?? 1);
        if ($size < 1 || $size > 100 || $page < 1) {
            throw new GraphQlInputException(__('pageSize must be 1 to 100 and currentPage at least 1.'));
        }

        $rows = $this->returns->listed($where);
        $items = [];
        foreach (array_slice($rows, ($page - 1) * $size, $size) as $row) {
            $items[] = $this->presenter->present($this->returns->find((int) $row['entity_id']));
        }

        return [
            'items' => $items,
            'total_count' => count($rows),
            'page_info' => [
                'page_size' => $size,
                'current_page' => $page,
                'total_pages' => (int) ceil(count($rows) / $size),
            ],
        ];
    }
}
