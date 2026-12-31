<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Observer;

use CommerceMigration\CategoryPermissions\Model\Config;
use CommerceMigration\CategoryPermissions\Service\GroupResolver;
use Magento\Framework\App\ActionFlag;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\UrlInterface;

/**
 * Groups the store keeps from searching are sent to the landing page.
 */
class GuardSearch implements ObserverInterface
{
    /** @var Config */
    private Config $config;

    /** @var GroupResolver */
    private GroupResolver $groups;

    /** @var ActionFlag */
    private ActionFlag $flag;

    /** @var UrlInterface */
    private UrlInterface $url;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param GroupResolver $groups
     * @param ActionFlag $flag
     * @param UrlInterface $url
     */
    public function __construct(
        Config $config,
        GroupResolver $groups,
        ActionFlag $flag,
        UrlInterface $url
    ) {
        $this->config = $config;
        $this->groups = $groups;
        $this->flag = $flag;
        $this->url = $url;
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer)
    {
        if (!$this->config->isEnabled()) {
            return;
        }

        if (!$this->config->isSearchDenied($this->groups->get())) {
            return;
        }

        $this->flag->set('', ActionInterface::FLAG_NO_DISPATCH, true);
        $landing = $this->url->getUrl('', ['_direct' => $this->config->landingPage()]);
        $observer->getEvent()->getData('controller_action')->getResponse()->setRedirect($landing);
    }
}
