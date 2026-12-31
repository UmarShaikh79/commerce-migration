<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\Resolver;

use CommerceMigration\Returns\Model\GraphQl\Shopper;
use CommerceMigration\Returns\Service\ReturnableItems;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * Whether an ordered item can still be sent back.
 */
class EligibleFlag implements ResolverInterface
{
    private Shopper $shopper;

    private ReturnableItems $returnable;

    public function __construct(Shopper $shopper, ReturnableItems $returnable)
    {
        $this->shopper = $shopper;
        $this->returnable = $returnable;
    }

    /**
     * @inheritdoc
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        if (!$context->getExtensionAttributes()->getIsCustomer() || !isset($value['model'])) {
            return false;
        }

        $order = $this->shopper->order($context, (int) $value['model']->getOrderId());

        return isset($this->returnable->of($order)[(int) $value['model']->getItemId()]);
    }
}
