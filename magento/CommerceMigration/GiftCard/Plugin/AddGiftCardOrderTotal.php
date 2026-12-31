<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Plugin;

use Magento\SalesGraphQl\Model\Resolver\OrderTotal;

/**
 * Adds what gift cards paid to the order totals of GraphQL.
 */
class AddGiftCardOrderTotal
{
    /**
     * Runs after resolve().
     *
     * @param OrderTotal $subject
     * @param array $result
     * @param mixed $field
     * @param mixed $context
     * @param mixed $info
     * @param array|null $value
     * @return array
     */
    public function afterResolve(OrderTotal $subject, $result, $field, $context, $info, ?array $value = null)
    {
        $order = $value['model'];
        $result['total_giftcard'] = [
            'value' => (float) $order->getData('gift_cards_amount'),
            'currency' => $order->getOrderCurrencyCode(),
        ];

        return $result;
    }
}
