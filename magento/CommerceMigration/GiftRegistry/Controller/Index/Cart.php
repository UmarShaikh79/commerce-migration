<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Controller\Index;

use CommerceMigration\GiftRegistry\Controller\ActionContext;
use CommerceMigration\GiftRegistry\Controller\CustomerAction;
use CommerceMigration\GiftRegistry\Data\Registry;
use CommerceMigration\GiftRegistry\Exception\RegistryException;
use CommerceMigration\GiftRegistry\Service\ItemService;
use CommerceMigration\GiftRegistry\Service\RegistryService;
use Magento\Checkout\Model\Session;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Wishlist\Controller\WishlistProviderInterface;

/**
 * Adds from the product page, the cart or the wish list.
 */
class Cart extends CustomerAction implements HttpPostActionInterface
{
    /** @var RegistryService */
    private RegistryService $registries;

    /** @var ItemService */
    private ItemService $items;

    /** @var Session */
    private Session $checkout;

    /** @var WishlistProviderInterface */
    private WishlistProviderInterface $wishlists;

    /**
     * Constructor.
     *
     * @param ActionContext $context
     * @param RegistryService $registries
     * @param ItemService $items
     * @param Session $checkout
     * @param WishlistProviderInterface $wishlists
     */
    public function __construct(
        ActionContext $context,
        RegistryService $registries,
        ItemService $items,
        Session $checkout,
        WishlistProviderInterface $wishlists
    ) {
        parent::__construct($context);
        $this->registries = $registries;
        $this->items = $items;
        $this->checkout = $checkout;
        $this->wishlists = $wishlists;
    }

    /**
     * @inheritDoc
     */
    public function execute(): Redirect
    {
        $registryId = (int) $this->request->getParam('entity');

        return $this->change(function (int $customerId) use ($registryId) {
            $registry = $this->registries->own($customerId, $registryId);
            $source = (string) $this->request->getParam('source', 'product');
            if ($source === 'cart') {
                return $this->fromCart($registry);
            }

            if ($source === 'wishlist') {
                return $this->fromWishlist($registry);
            }

            $this->items->add(
                $registry,
                (int) $this->request->getParam('product'),
                (float) $this->request->getParam('qty', 1) ?: 1.0,
                $this->request->getParams()
            );

            return __('The product has been added to the gift registry.');
        }, 'giftregistry/index/items', ['id' => $registryId]);
    }

    /**
     * Moves the cart's products to the registry.
     *
     * @param Registry $registry
     * @return \Magento\Framework\Phrase
     */
    private function fromCart(Registry $registry): \Magento\Framework\Phrase
    {
        $quote = $this->checkout->getQuote();
        $count = 0;
        foreach ($quote->getAllVisibleItems() as $line) {
            $request = (array) $line->getBuyRequest()->getData();
            try {
                $this->items->add($registry, (int) $line->getProductId(), (float) $line->getQty(), $request);
            } catch (RegistryException $exception) {
                continue;
            }

            $count += $line->getQty();
            $quote->removeItem($line->getId());
        }

        $quote->setTotalsCollectedFlag(false)->collectTotals()->save();

        return __('%1 item(s) have been added to the gift registry.', $count);
    }

    /**
     * Copies the wish list's products to the registry.
     *
     * @param Registry $registry
     * @return \Magento\Framework\Phrase
     */
    private function fromWishlist(Registry $registry): \Magento\Framework\Phrase
    {
        $wishlist = $this->wishlists->getWishlist();
        $count = 0;
        foreach ($wishlist ? $wishlist->getItemCollection() : [] as $wish) {
            $request = (array) $wish->getBuyRequest()->getData();
            try {
                $this->items->add($registry, (int) $wish->getProductId(), (float) $wish->getQty() ?: 1.0, $request);
                $count++;
            } catch (RegistryException $exception) {
                continue;
            }
        }

        return __('%1 item(s) have been added to the gift registry.', $count);
    }
}
