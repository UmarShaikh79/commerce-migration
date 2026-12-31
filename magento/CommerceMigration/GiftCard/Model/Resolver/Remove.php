<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Resolver;

use CommerceMigration\GiftCard\Service\CardByCode;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\QuoteGraphQl\Model\Cart\GetCartForUser;

/**
 * Removes a gift card on a cart.
 */
class Remove implements ResolverInterface
{
    /** @var \Magento\QuoteGraphQl\Model\Cart\GetCartForUser */
    private GetCartForUser $carts;

    /** @var \CommerceMigration\GiftCard\Service\CardByCode */
    private CardByCode $cardByCode;

    /**
     * Constructor.
     *
     * @param GetCartForUser $carts
     * @param CardByCode $cardByCode
     */
    public function __construct(
        GetCartForUser $carts,
        CardByCode $cardByCode
    ) {
        $this->carts = $carts;
        $this->cardByCode = $cardByCode;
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
        $input = (array) ($args['input'] ?? []);
        if (empty($input['cart_id'])) {
            throw new GraphQlInputException(__('The cart id or the code is missing.'));
        }

        if (empty($input['gift_card_code'])) {
            throw new GraphQlInputException(__('The cart id or the code is missing.'));
        }

        $storeId = (int) $context->getExtensionAttributes()->getStore()->getId();
        $cart = $this->carts->execute($input['cart_id'], (int) $context->getUserId(), $storeId);
        try {
            $this->cardByCode->remove($cart, trim((string) $input['gift_card_code']));
        } catch (LocalizedException $exception) {
            throw new GraphQlInputException(__($exception->getMessage()), $exception);
        }

        return ['cart' => ['model' => $cart]];
    }
}
