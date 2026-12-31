<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\ViewModel;

use CommerceMigration\MultipleWishlist\Exception\WishlistException;
use CommerceMigration\MultipleWishlist\Service\SearchService;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Data\Helper\PostHelper;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Wishlist\Model\WishlistFactory;

/**
 * What the public search pages show.
 */
class Search implements ArgumentInterface
{
    private SearchService $search;

    private RequestInterface $request;

    private WishlistFactory $wishlistFactory;

    private PostHelper $postHelper;

    private UrlInterface $url;

    private string $message = '';

    public function __construct(
        SearchService $search,
        RequestInterface $request,
        WishlistFactory $wishlistFactory,
        PostHelper $postHelper,
        UrlInterface $url
    ) {
        $this->search = $search;
        $this->request = $request;
        $this->wishlistFactory = $wishlistFactory;
        $this->postHelper = $postHelper;
        $this->url = $url;
    }

    /**
     * @return array<int, array<string, mixed>> Matching lists; empty with a message when the input is too short.
     */
    public function results(): array
    {
        try {
            return $this->search->search($this->request->getParams());
        } catch (WishlistException $exception) {
            $this->message = $exception->getMessage();

            return [];
        }
    }

    public function message(): string
    {
        return $this->message;
    }

    /**
     * @return \Magento\Wishlist\Model\Item[] Items of the public list asked for.
     */
    public function items(): array
    {
        $list = $this->search->publicList((int) $this->request->getParam('wishlist_id'));
        if ($list === []) {
            return [];
        }

        $wishlist = $this->wishlistFactory->create()->load((int) $list['wishlist_id']);

        return $wishlist->getItemCollection()->setVisibilityFilter()->getItems();
    }

    /**
     * Post data that adds an item of a shared list to the cart, as Open Source's shared page does.
     */
    public function addToCart(int $itemId): string
    {
        return (string) $this->postHelper->getPostData(
            $this->url->getUrl('wishlist/shared/cart'),
            ['item' => $itemId]
        );
    }
}
