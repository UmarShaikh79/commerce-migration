<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Observer;

use CommerceMigration\CmsHierarchy\Model\Config;
use CommerceMigration\CmsHierarchy\Service\PageNodes;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Keeps the trees in step with a saved page.
 */
class SavePageNodes implements ObserverInterface
{
    /** @var Config */
    private Config $config;

    /** @var PageNodes */
    private PageNodes $pageNodes;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param PageNodes $pageNodes
     */
    public function __construct(Config $config, PageNodes $pageNodes)
    {
        $this->config = $config;
        $this->pageNodes = $pageNodes;
    }

    /**
     * Follows a changed URL key, then what the page form asked for.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        if (!$this->config->isEnabled()) {
            return;
        }

        $page = $observer->getEvent()->getData('object');
        $pageId = (int) $page->getId();
        $identifier = (string) $page->getIdentifier();
        if ($page->getOrigData('identifier') !== null) {
            if ($page->getOrigData('identifier') !== $identifier) {
                $this->pageNodes->rename($pageId, $identifier);
            }
        }

        // Without a readable choice the page keeps the places it has.
        $parents = json_decode((string) $page->getData('hierarchy_nodes'), true);
        if (!is_array($parents)) {
            return;
        }

        $storeIds = array_map('intval', (array) ($page->getData('store_id') ?: $page->getStores()));
        $this->pageNodes->assign($pageId, $identifier, $storeIds, $parents);
        $this->applyTop($page, $pageId, $identifier, $storeIds);
    }

    /**
     * Adds or removes the page at the top of the tree when that box was changed.
     *
     * @param \Magento\Framework\DataObject $page
     * @param int $pageId
     * @param string $identifier
     * @param int[] $storeIds
     * @return void
     */
    private function applyTop($page, int $pageId, string $identifier, array $storeIds): void
    {
        $was = (bool) $page->getData('hierarchy_root_was');
        $now = (bool) $page->getData('hierarchy_root');
        if ($was === $now) {
            return;
        }

        if ($now) {
            $this->pageNodes->addToTop($pageId, $identifier, $storeIds);
            return;
        }

        $this->pageNodes->removeFromTop($pageId);
    }
}
