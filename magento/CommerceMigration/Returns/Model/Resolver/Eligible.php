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
use CommerceMigration\Returns\Service\ReturnableItems;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * Items of an order that can still be sent back.
 */
class Eligible implements ResolverInterface
{
    private Shopper $shopper;

    private Presenter $presenter;

    private ReturnableItems $returnable;

    public function __construct(Shopper $shopper, Presenter $presenter, ReturnableItems $returnable)
    {
        $this->shopper = $shopper;
        $this->presenter = $presenter;
        $this->returnable = $returnable;
    }

    /**
     * @inheritdoc
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $order = $this->shopper->order($context, (int) $value['model']->getEntityId());
        $items = [];
        foreach (array_keys($this->returnable->of($order)) as $itemId) {
            $items[] = $this->presenter->orderItem((int) $itemId);
        }

        return $items;
    }
}
