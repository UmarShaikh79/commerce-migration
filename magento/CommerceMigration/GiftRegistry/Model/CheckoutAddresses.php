<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Model;

use CommerceMigration\GiftRegistry\Model\Config;
use CommerceMigration\GiftRegistry\Service\RegistryAddress;
use Magento\Checkout\Model\ConfigProviderInterface;
use Magento\Checkout\Model\Session;
use Magento\Customer\Model\Session as CustomerSession;

/**
 * Gives checkout the registry addresses of the cart, for signed-in buyers.
 */
class CheckoutAddresses implements ConfigProviderInterface
{
    /** @var Session */
    private Session $checkout;

    /** @var CustomerSession */
    private CustomerSession $customer;

    /** @var RegistryAddress */
    private RegistryAddress $addresses;

    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param Session $checkout
     * @param CustomerSession $customer
     * @param RegistryAddress $addresses
     * @param Config $config
     */
    public function __construct(
        Session $checkout,
        CustomerSession $customer,
        RegistryAddress $addresses,
        Config $config
    ) {
        $this->checkout = $checkout;
        $this->customer = $customer;
        $this->addresses = $addresses;
        $this->config = $config;
    }

    /**
     * @inheritDoc
     */
    public function getConfig()
    {
        if (!$this->config->isEnabled()) {
            return [];
        }

        if (!$this->customer->isLoggedIn()) {
            return [];
        }

        return ['commerceRegistryAddresses' => $this->addresses->standIns($this->checkout->getQuote())];
    }
}
