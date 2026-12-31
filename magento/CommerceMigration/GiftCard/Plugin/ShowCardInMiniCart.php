<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Plugin;

use CommerceMigration\GiftCard\Helper\CartOptions;
use Magento\Checkout\CustomerData\AbstractItem;
use Magento\Quote\Model\Quote\Item;

/**
 * The mini cart lists what the buyer typed, as the cart page does.
 */
class ShowCardInMiniCart
{
    /** @var CartOptions */
    private CartOptions $options;

    /**
     * Constructor.
     *
     * @param CartOptions $options
     */
    public function __construct(CartOptions $options)
    {
        $this->options = $options;
    }

    /**
     * Runs around getItemData().
     *
     * @param AbstractItem $subject
     * @param callable $proceed
     * @param Item $item
     * @return array
     */
    public function aroundGetItemData(AbstractItem $subject, callable $proceed, Item $item)
    {
        $data = $proceed($item);
        if ($item->getProductType() === 'giftcard') {
            $data['options'] = $this->options->getOptions($item);
        }

        return $data;
    }
}
