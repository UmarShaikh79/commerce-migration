<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Resolver;

use CommerceMigration\GiftCard\Model\Product\Type\GiftCard;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * What the buyer chose for a gift card in the cart.
 */
class CartItemField implements ResolverInterface
{
    /**
     * @inheritdoc
     */
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $item = $value['model'];
        if ($field->getName() === 'amount') {
            return [
                'value' => (float) $this->chosen($item, GiftCard::AMOUNT),
                'currency' => $item->getQuote()->getBaseCurrencyCode(),
            ];
        }

        return $this->chosen($item, 'giftcard_' . $field->getName());
    }

    /**
     * Chosen the cart item field.
     *
     * @param \Magento\Quote\Model\Quote\Item $item
     * @param string $code
     * @return string
     */
    private function chosen($item, string $code): string
    {
        $option = $item->getOptionByCode($code);

        return $option === null ? '' : (string) $option->getValue();
    }
}
