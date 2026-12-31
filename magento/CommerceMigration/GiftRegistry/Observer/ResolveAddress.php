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
 * Puts the real registry address in place of the stand-in.
 */
class ResolveAddress implements ObserverInterface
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
     * Listens to sales_quote_address_save_before.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $this->addresses->resolve($observer->getEvent()->getDataObject());
    }
}
