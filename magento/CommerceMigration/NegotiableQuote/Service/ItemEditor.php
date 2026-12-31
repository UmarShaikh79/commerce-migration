<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Service;

use CommerceMigration\NegotiableQuote\Data\QuoteEdit;
use CommerceMigration\NegotiableQuote\Exception\QuoteException;
use CommerceMigration\NegotiableQuote\Service\QuoteEditLock;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;

/**
 * Changes the lines of a quote: quantities, removals and new products.
 */
class ItemEditor
{
    /** @var ProductRepositoryInterface */
    private ProductRepositoryInterface $products;

    /** @var QuoteEditLock */
    private QuoteEditLock $lock;

    /** @var CartRepositoryInterface */
    private CartRepositoryInterface $carts;

    /**
     * Constructor.
     *
     * @param ProductRepositoryInterface $products
     * @param QuoteEditLock $lock
     * @param CartRepositoryInterface $carts
     */
    public function __construct(
        ProductRepositoryInterface $products,
        QuoteEditLock $lock,
        CartRepositoryInterface $carts
    ) {
        $this->products = $products;
        $this->lock = $lock;
        $this->carts = $carts;
    }

    /**
     * Apply the changes and save the cart when there are any.
     *
     * @param Quote $cart
     * @param QuoteEdit $edit
     * @return bool Whether a line changed.
     * @throws QuoteException
     */
    public function apply(Quote $cart, QuoteEdit $edit): bool
    {
        $changed = $this->lock->unlocked(function () use ($cart, $edit): bool {
            $removed = $this->remove($cart, $edit);
            $resized = $this->resize($cart, $edit);
            $added = $this->add($cart, $edit);

            return $removed || $resized || $added;
        });
        if (!$changed) {
            return false;
        }

        if (!$cart->getAllVisibleItems()) {
            throw new QuoteException(__('A quote needs at least one product. Close it instead.'));
        }

        $cart->setTotalsCollectedFlag(false)->collectTotals();
        $this->carts->save($cart);

        return true;
    }

    /**
     * The list price of every line of a cart.
     *
     * @param Quote $cart
     * @return array<int, float>
     */
    public function prices(Quote $cart): array
    {
        $prices = [];
        foreach ($cart->getAllVisibleItems() as $item) {
            $prices[(int) $item->getId()] = (float) $item->getCalculationPrice();
        }

        return $prices;
    }

    /**
     * The quantity of every line of a cart.
     *
     * @param Quote $cart
     * @return array<int, float>
     */
    public function quantities(Quote $cart): array
    {
        $quantities = [];
        foreach ($cart->getAllVisibleItems() as $item) {
            $quantities[(int) $item->getId()] = (float) $item->getQty();
        }

        return $quantities;
    }

    /**
     * Remove the item editor.
     *
     * @param Quote $cart
     * @param QuoteEdit $edit
     * @return bool
     */
    private function remove(Quote $cart, QuoteEdit $edit): bool
    {
        $changed = false;
        foreach ($cart->getAllVisibleItems() as $item) {
            if (!in_array((int) $item->getId(), $edit->getRemoved(), true)) {
                continue;
            }

            $cart->removeItem($item->getId());
            $changed = true;
        }

        return $changed;
    }

    /**
     * Resize the item editor.
     *
     * @param Quote $cart
     * @param QuoteEdit $edit
     * @return bool
     * @throws QuoteException
     */
    private function resize(Quote $cart, QuoteEdit $edit): bool
    {
        $changed = false;
        foreach ($cart->getAllVisibleItems() as $item) {
            $qty = $edit->getQuantities()[(int) $item->getId()] ?? null;
            if ($qty === null) {
                continue;
            }

            if ($item->isDeleted()) {
                continue;
            }

            if ((float) $item->getQty() === $qty) {
                continue;
            }

            if ($qty <= 0) {
                throw new QuoteException(__('Enter a quantity above zero, or remove the line.'));
            }

            $item->setQty($qty);
            if ($item->getHasError()) {
                throw new QuoteException(__('%1: %2', $item->getName(), $item->getMessage()));
            }

            $changed = true;
        }

        return $changed;
    }

    /**
     * Add the item editor.
     *
     * @param Quote $cart
     * @param QuoteEdit $edit
     * @return bool
     * @throws QuoteException
     */
    private function add(Quote $cart, QuoteEdit $edit): bool
    {
        if ($edit->getSku() === '') {
            return false;
        }

        try {
            $product = $this->products->get($edit->getSku(), false, (int) $cart->getStoreId(), true);
        } catch (NoSuchEntityException $exception) {
            throw new QuoteException(__('There is no product with the SKU %1.', $edit->getSku()));
        }

        $added = $cart->addProduct($product, max(1.0, $edit->getSkuQty()));
        if (is_string($added)) {
            throw new QuoteException(__('%1: %2', $edit->getSku(), $added));
        }

        return true;
    }
}
