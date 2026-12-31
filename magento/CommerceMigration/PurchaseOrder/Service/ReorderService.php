<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Service;

use CommerceMigration\PurchaseOrder\Exception\PurchaseOrderException;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Orders;
use Magento\Checkout\Model\Cart;
use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;

/**
 * Puts the products of a purchase order into the cart again.
 */
class ReorderService
{
    /** @var Orders */
    private Orders $orders;

    /** @var CartRepositoryInterface */
    private CartRepositoryInterface $carts;

    /** @var Cart */
    private Cart $cart;

    /**
     * Constructor.
     *
     * @param Orders $orders
     * @param CartRepositoryInterface $carts
     * @param Cart $cart
     */
    public function __construct(
        Orders $orders,
        CartRepositoryInterface $carts,
        Cart $cart
    ) {
        $this->orders = $orders;
        $this->carts = $carts;
        $this->cart = $cart;
    }

    /**
     * Add to cart.
     *
     * @param array<string,mixed> $order A purchase order the customer may see.
     * @return string[] Why lines were left out.
     * @throws PurchaseOrderException
     */
    public function addToCart(array $order): array
    {
        try {
            $items = $this->carts->get((int) $order['quote_id'])->getAllVisibleItems();
        } catch (LocalizedException $exception) {
            throw new PurchaseOrderException(__('The products of this purchase order are no longer known.'));
        }

        $errors = [];
        foreach ($items as $item) {
            try {
                $request = $item->getBuyRequest()->setData('qty', $item->getQty())->unsetData('custom_price');
                $this->cart->addProduct((int) $item->getProduct()->getId(), $request);
            } catch (LocalizedException $exception) {
                $errors[] = (string) __('%1: %2', $item->getName(), $exception->getMessage());
            }
        }

        $this->cart->save();

        return $errors;
    }
}
