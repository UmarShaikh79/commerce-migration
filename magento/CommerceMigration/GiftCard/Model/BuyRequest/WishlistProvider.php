<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\BuyRequest;

use Magento\Wishlist\Model\Wishlist\BuyRequest\BuyRequestDataProviderInterface;
use Magento\Wishlist\Model\Wishlist\Data\WishlistItem;

class WishlistProvider implements BuyRequestDataProviderInterface
{
    /** @var GiftCardOptionReader */
    private GiftCardOptionReader $reader;

    /**
     * Constructor.
     *
     * @param GiftCardOptionReader $reader
     */
    public function __construct(GiftCardOptionReader $reader)
    {
        $this->reader = $reader;
    }

    /**
     * @inheritdoc
     */
    public function execute(WishlistItem $item, ?int $productId): array
    {
        $selected = [];
        foreach ((array) $item->getSelectedOptions() as $option) {
            $selected[] = $option->getId();
        }

        $entered = [];
        foreach ((array) $item->getEnteredOptions() as $option) {
            $entered[$option->getUid()] = $option->getValue();
        }

        return $this->reader->read($selected, $entered);
    }
}
