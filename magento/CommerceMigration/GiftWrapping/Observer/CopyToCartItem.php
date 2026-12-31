<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Keeps a line's wrapping when the admin reorders or edits an order.
 */
class CopyToCartItem implements ObserverInterface
{
    /**
     * Listens to sales_convert_order_item_to_quote_item.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $wrappingId = $observer->getEvent()->getOrderItem()->getData('gw_id');
        if ($wrappingId) {
            $observer->getEvent()->getQuoteItem()->setData('gw_id', $wrappingId);
        }
    }
}
