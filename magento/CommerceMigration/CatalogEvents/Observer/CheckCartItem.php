<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Observer;

use CommerceMigration\CatalogEvents\Model\Config;
use CommerceMigration\CatalogEvents\Model\ResourceModel\Events;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * A line whose sale ended stops the checkout.
 */
class CheckCartItem implements ObserverInterface
{
    /** @var Config */
    private Config $config;

    /** @var Events */
    private Events $events;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param Events $events
     */
    public function __construct(Config $config, Events $events)
    {
        $this->config = $config;
        $this->events = $events;
    }

    /**
     * Listens to sales_quote_item_qty_set_after.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $item = $observer->getEvent()->getItem();
        if (!$item->getEventId()) {
            return;
        }

        if (!$this->config->isEnabled()) {
            return;
        }

        $event = $this->events->find((int) $item->getEventId());
        if ($event === null) {
            return;
        }

        if ($event->isOpen()) {
            return;
        }

        $item->setHasError(true)->setMessage((string) __('This product is no longer on sale.'));
        if ($item->getQuote()) {
            $item->getQuote()->setHasError(true)->addMessage(__('Some of these products can no longer be sold.'));
        }
    }
}
