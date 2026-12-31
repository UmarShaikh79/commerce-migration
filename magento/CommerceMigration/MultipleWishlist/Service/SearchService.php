<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Service;

use CommerceMigration\MultipleWishlist\Exception\WishlistException;
use CommerceMigration\MultipleWishlist\Model\ResourceModel\Lists;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Finds the public lists of this website by their owner.
 */
class SearchService
{
    private Lists $lists;

    private StoreManagerInterface $storeManager;

    public function __construct(Lists $lists, StoreManagerInterface $storeManager)
    {
        $this->lists = $lists;
        $this->storeManager = $storeManager;
    }

    /**
     * By an email when one is given, else by both names.
     *
     * @param array<string, mixed> $params email, or firstname and lastname.
     * @return array<int, array<string, mixed>>
     * @throws WishlistException
     */
    public function search(array $params): array
    {
        $websiteId = (int) $this->storeManager->getStore()->getWebsiteId();
        $email = trim((string) ($params['email'] ?? ''));
        if ($email !== '') {
            return $this->byEmail($email, $websiteId);
        }

        $first = trim((string) ($params['firstname'] ?? ''));
        $last = trim((string) ($params['lastname'] ?? ''));
        if (mb_strlen($first) < 2) {
            throw new WishlistException(__('Please enter at least 2 letters of the first name.'));
        }

        if (mb_strlen($last) < 2) {
            throw new WishlistException(__('Please enter at least 2 letters of the last name.'));
        }

        return $this->lists->publicByName($first, $last, $websiteId);
    }

    /**
     * @return array<string, mixed> Empty when the list is not public here.
     */
    public function publicList(int $wishlistId): array
    {
        return $this->lists->publicList($wishlistId, (int) $this->storeManager->getStore()->getWebsiteId());
    }

    private function byEmail(string $email, int $websiteId): array
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new WishlistException(__('Please enter a valid email address.'));
        }

        return $this->lists->publicByEmail($email, $websiteId);
    }
}
