<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Observer;

use CommerceMigration\CustomerAttributes\Service\OrderValueService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Puts the stored values on order addresses that are read.
 */
class LoadOrderAddressValues implements ObserverInterface
{
    /** @var OrderValueService */
    private OrderValueService $service;

    /**
     * Constructor.
     *
     * @param OrderValueService $service
     */
    public function __construct(OrderValueService $service)
    {
        $this->service = $service;
    }

    /**
     * On the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $one = $observer->getEvent()->getData('address');
        $many = $observer->getEvent()->getData('order_address_collection');
        foreach ($one ? [$one] : ($many ?? []) as $address) {
            $this->service->loadAddress('order_address', $address);
        }
    }
}
