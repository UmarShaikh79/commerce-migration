<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Model\Resolver;

use CommerceMigration\StoreCredit\Service\CartService;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\QuoteGraphQl\Model\Cart\GetCartForUser;

/**
 * Stops paying with store credit on a cart.
 */
class Remove implements ResolverInterface
{
    /** @var \Magento\QuoteGraphQl\Model\Cart\GetCartForUser */
    private GetCartForUser $carts;

    /** @var \CommerceMigration\StoreCredit\Service\CartService */
    private CartService $cartService;

    /**
     * Constructor.
     *
     * @param GetCartForUser $carts
     * @param CartService $cartService
     */
    public function __construct(
        GetCartForUser $carts,
        CartService $cartService
    ) {
        $this->carts = $carts;
        $this->cartService = $cartService;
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
        if (!$context->getUserId()) {
            throw new GraphQlAuthorizationException(__('Please specify a valid customer'));
        }

        if (empty($args['input']['cart_id'])) {
            throw new GraphQlInputException(__('Required parameter "%1" is missing', 'cart_id'));
        }

        $storeId = (int) $context->getExtensionAttributes()->getStore()->getId();
        $cart = $this->carts->execute($args['input']['cart_id'], (int) $context->getUserId(), $storeId);
        try {
            $this->cartService->toggle($cart, false);
        } catch (LocalizedException $exception) {
            throw new GraphQlInputException(__($exception->getMessage()), $exception);
        }

        return ['cart' => ['model' => $cart]];
    }
}
