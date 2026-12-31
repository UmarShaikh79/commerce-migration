<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\BuyRequest;

use Magento\Quote\Model\Cart\BuyRequest\BuyRequestDataProviderInterface;
use Magento\Quote\Model\Cart\Data\CartItem;

class CartProvider implements BuyRequestDataProviderInterface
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
    public function execute(CartItem $item): array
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
