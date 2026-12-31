<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Observer;

use CommerceMigration\CmsHierarchy\Data\Node;
use CommerceMigration\CmsHierarchy\Model\Config;
use CommerceMigration\CmsHierarchy\Service\CurrentNode;
use CommerceMigration\CmsHierarchy\Service\ScopeTree;
use Magento\Framework\Data\Tree\Node as MenuNode;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Adds the trees marked for it to the main menu of the shop.
 */
class TopMenu implements ObserverInterface
{
    /** @var Config */
    private Config $config;

    /** @var ScopeTree */
    private ScopeTree $trees;

    /** @var CurrentNode */
    private CurrentNode $current;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /** @var UrlInterface */
    private UrlInterface $url;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param ScopeTree $trees
     * @param CurrentNode $current
     * @param StoreManagerInterface $stores
     * @param UrlInterface $url
     */
    public function __construct(
        Config $config,
        ScopeTree $trees,
        CurrentNode $current,
        StoreManagerInterface $stores,
        UrlInterface $url
    ) {
        $this->config = $config;
        $this->trees = $trees;
        $this->current = $current;
        $this->stores = $stores;
        $this->url = $url;
    }

    /**
     * Appends the nodes below the categories.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        if (!$this->config->isEnabled()) {
            return;
        }

        $menu = $observer->getEvent()->getData('menu');
        $current = $this->current->get();
        $active = $current === null ? [] : $current->getPathIds();
        $added = [];
        foreach ($this->trees->forStore((int) $this->stores->getStore()->getId()) as $node) {
            $parent = $node->parentId === null ? $menu : ($added[$node->parentId] ?? null);
            if ($parent === null) {
                continue;
            }

            if (!$this->isListed($node)) {
                continue;
            }

            $item = new MenuNode(
                [
                    'name' => $node->getTitle(),
                    'id' => 'cms-hierarchy-node-' . $node->id,
                    'url' => $this->url->getUrl('', ['_direct' => $node->requestUrl]),
                    'is_active' => in_array($node->id, $active, true),
                ],
                'id',
                $menu->getTree(),
                $parent
            );
            $parent->addChild($item);
            $added[$node->id] = $item;
        }
    }

    /**
     * A top node is listed when asked for; the ones below unless left out.
     *
     * @param Node $node
     * @return bool
     */
    private function isListed(Node $node): bool
    {
        if (!$node->isShown()) {
            return false;
        }

        if ($node->parentId === null) {
            return $node->getSetting('top_menu_visibility') === 1;
        }

        return $node->getSetting('top_menu_excluded') !== 1;
    }
}
