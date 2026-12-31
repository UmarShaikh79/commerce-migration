<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Resolver;

use CommerceMigration\GiftCard\Model\Resolver\Money;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * What a gift card on a wishlist was set up with.
 */
class WishlistOptions implements ResolverInterface
{
    /** @var Money */
    private Money $money;

    /**
     * Constructor.
     *
     * @param Money $money
     */
    public function __construct(
        Money $money
    ) {
        $this->money = $money;
    }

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
        $item = $value['itemModel'];
        $buyRequest = $item->getBuyRequest();
        $store = $context->getExtensionAttributes()->getStore();
        $result = [];
        foreach (['sender_name', 'sender_email', 'recipient_name', 'recipient_email', 'message'] as $key) {
            $result[$key] = $buyRequest->getData('giftcard_' . $key);
        }

        $amount = (string) $buyRequest->getData('giftcard_amount');
        $custom = (string) $buyRequest->getData('custom_giftcard_amount');
        $result['amount'] = is_numeric($amount) ? $this->money->fromBase((float) $amount, $store) : null;
        $result['custom_giftcard_amount'] = is_numeric($custom)
            ? ['value' => (float) $custom, 'currency' => $store->getCurrentCurrency()->getCode()]
            : null;

        return $result;
    }
}
