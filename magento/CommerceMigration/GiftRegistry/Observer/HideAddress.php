<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Observer;

use Magento\Framework\View\DesignInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * The buyer does not see where a registry gift goes. Only the admin panel shows it; pages and emails do not,
 * also when the order was placed through the API.
 */
class HideAddress implements ObserverInterface
{
    /** @var DesignInterface */
    private DesignInterface $design;

    /**
     * Constructor.
     *
     * @param DesignInterface $design
     */
    public function __construct(DesignInterface $design)
    {
        $this->design = $design;
    }

    /**
     * Listens to customer_address_format.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $address = $observer->getEvent()->getAddress();
        if (!$address->getData('giftregistry_item_id')) {
            return;
        }

        if ($this->design->getArea() === 'adminhtml') {
            return;
        }

        $text = (string) __("Ship to the gift registry owner's address.");
        $type = $observer->getEvent()->getType();
        $type->setDefaultFormat($text)->setData('format', $text);
    }
}
