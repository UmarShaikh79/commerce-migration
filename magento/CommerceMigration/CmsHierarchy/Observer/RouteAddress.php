<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Observer;

use CommerceMigration\CmsHierarchy\Data\Address;
use CommerceMigration\CmsHierarchy\Model\Config;
use CommerceMigration\CmsHierarchy\Service\AddressResolver;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Makes the addresses of the tree work, before Magento looks for a CMS page.
 */
class RouteAddress implements ObserverInterface
{
    /** @var Config */
    private Config $config;

    /** @var AddressResolver */
    private AddressResolver $resolver;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /** @var UrlInterface */
    private UrlInterface $url;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param AddressResolver $resolver
     * @param StoreManagerInterface $stores
     * @param UrlInterface $url
     */
    public function __construct(
        Config $config,
        AddressResolver $resolver,
        StoreManagerInterface $stores,
        UrlInterface $url
    ) {
        $this->config = $config;
        $this->resolver = $resolver;
        $this->stores = $stores;
        $this->url = $url;
    }

    /**
     * Opens, redirects or hides the requested address.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $condition = $observer->getEvent()->getData('condition');
        $identifier = (string) $condition->getIdentifier();
        if ($identifier === '') {
            return;
        }

        if (!$this->config->isEnabled()) {
            return;
        }

        $address = $this->resolver->resolve($identifier, (int) $this->stores->getStore()->getId());
        if ($address->action === Address::OPEN) {
            $condition->setIdentifier($address->target);
            return;
        }

        if ($address->action === Address::REDIRECT) {
            $condition->setRedirectUrl($this->url->getUrl('', ['_direct' => $address->target]));
            return;
        }

        if ($address->action === Address::HIDE) {
            $condition->setContinue(false);
        }
    }
}
