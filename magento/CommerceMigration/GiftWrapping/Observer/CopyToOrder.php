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
 * Takes the wrapping amounts to the order; Magento's own conversion keeps only the fields it knows.
 */
class CopyToOrder implements ObserverInterface
{
    /** The choice, then every amount with its base twin. */
    private const FIELDS = [
        'gw_id', 'gw_allow_gift_receipt', 'gw_add_card',
        'gw_base_price', 'gw_price', 'gw_base_tax_amount', 'gw_tax_amount',
        'gw_base_price_incl_tax', 'gw_price_incl_tax',
        'gw_items_base_price', 'gw_items_price', 'gw_items_base_tax_amount', 'gw_items_tax_amount',
        'gw_items_base_price_incl_tax', 'gw_items_price_incl_tax',
        'gw_card_base_price', 'gw_card_price', 'gw_card_base_tax_amount', 'gw_card_tax_amount',
        'gw_card_base_price_incl_tax', 'gw_card_price_incl_tax',
    ];

    /**
     * Listens to sales_model_service_quote_submit_before.
     *
     * Only the wrapping fields: copying Magento's whole address fieldset would also put the shipping name
     * over the customer's name on the order.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $quote = $observer->getEvent()->getQuote();
        $address = $quote->isVirtual() ? $quote->getBillingAddress() : $quote->getShippingAddress();
        $order = $observer->getEvent()->getOrder();
        foreach (self::FIELDS as $field) {
            $order->setData($field, $address->getData($field));
        }
    }
}
