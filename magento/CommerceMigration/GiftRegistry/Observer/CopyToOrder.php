<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Observer;

use CommerceMigration\GiftRegistry\Service\RegistryAddress;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Keeps on the order which lines and address are a registry's, and refuses a stand-in for billing.
 */
class CopyToOrder implements ObserverInterface
{
    /** @var RegistryAddress */
    private RegistryAddress $addresses;

    /**
     * Constructor.
     *
     * @param RegistryAddress $addresses
     */
    public function __construct(RegistryAddress $addresses)
    {
        $this->addresses = $addresses;
    }

    /**
     * Listens to sales_model_service_quote_submit_before.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $quote = $observer->getEvent()->getQuote();
        $this->addresses->assertOwnBilling($quote);
        $itemId = $quote->isVirtual() ? null : $quote->getShippingAddress()->getData('giftregistry_item_id');
        $shipping = $observer->getEvent()->getOrder()->getShippingAddress();
        if ($itemId) {
            if ($shipping) {
                $shipping->setData('giftregistry_item_id', $itemId);
            }
        }

        // Magento's own conversion drops fields it does not know, so the lines are copied here.
        foreach ($observer->getEvent()->getOrder()->getItems() as $line) {
            $quoteLine = $quote->getItemById($line->getQuoteItemId());
            if (!$quoteLine) {
                continue;
            }

            if (!$quoteLine->getData('giftregistry_item_id')) {
                continue;
            }

            $line->setData('giftregistry_item_id', $quoteLine->getData('giftregistry_item_id'));
        }
    }
}
