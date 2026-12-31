<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Observer;

use CommerceMigration\CategoryPermissions\Model\Config;
use CommerceMigration\CategoryPermissions\Service\AccessService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\UrlInterface;

/**
 * Sends a visitor who may not see the product to the landing page.
 */
class GuardProductPage implements ObserverInterface
{
    /** @var AccessService */
    private AccessService $access;

    /** @var Config */
    private Config $config;

    /** @var UrlInterface */
    private UrlInterface $url;

    /**
     * Constructor.
     *
     * @param AccessService $access
     * @param Config $config
     * @param UrlInterface $url
     */
    public function __construct(
        AccessService $access,
        Config $config,
        UrlInterface $url
    ) {
        $this->access = $access;
        $this->config = $config;
        $this->url = $url;
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer)
    {
        $product = $observer->getEvent()->getData('product');
        if ($this->access->canView((int) $product->getId())) {
            return;
        }

        $landing = $this->url->getUrl('', ['_direct' => $this->config->landingPage()]);
        $observer->getEvent()->getData('controller_action')->getResponse()->setRedirect($landing);

        throw new LocalizedException(__('You may need more permissions to access this product.'));
    }
}
