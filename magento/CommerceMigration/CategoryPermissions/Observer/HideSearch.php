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
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Removes the search box and the advanced search link for those groups.
 */
class HideSearch implements ObserverInterface
{
    /** @var Config */
    private Config $config;

    /** @var GroupResolver */
    private GroupResolver $groups;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param GroupResolver $groups
     */
    public function __construct(
        Config $config,
        GroupResolver $groups
    ) {
        $this->config = $config;
        $this->groups = $groups;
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

        $observer->getEvent()->getData('layout')->getUpdate()->addHandle('commerce_search_denied');
    }
}
