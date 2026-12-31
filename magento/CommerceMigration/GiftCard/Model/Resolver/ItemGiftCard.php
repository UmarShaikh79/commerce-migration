<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Resolver;

use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * Who a bought gift card is from and for.
 */
class ItemGiftCard implements ResolverInterface
{
    /**
     * @inheritdoc
     */
    public function resolve(
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ) {
        $item = $value['model'];
        if (method_exists($item, 'getOrderItem')) {
            if ($item->getOrderItem()) {
                $item = $item->getOrderItem();
            }
        }

        $options = (array) $item->getProductOptions();
        $result = [];
        foreach (['sender_name', 'sender_email', 'recipient_name', 'recipient_email', 'message'] as $key) {
            $result[$key] = $options['giftcard_' . $key] ?? null;
        }

        return $result;
    }
}
