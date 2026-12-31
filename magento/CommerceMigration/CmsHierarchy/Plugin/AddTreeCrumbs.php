<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Plugin;

use CommerceMigration\CmsHierarchy\Service\CurrentNode;
use CommerceMigration\CmsHierarchy\Service\ScopeTree;
use Magento\Cms\Block\Page;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Puts the nodes above a page into its breadcrumbs, ahead of the page's own entry.
 */
class AddTreeCrumbs
{
    /** @var CurrentNode */
    private CurrentNode $current;

    /** @var ScopeTree */
    private ScopeTree $trees;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /** @var UrlInterface */
    private UrlInterface $url;

    /**
     * Constructor.
     *
     * @param CurrentNode $current
     * @param ScopeTree $trees
     * @param StoreManagerInterface $stores
     * @param ScopeConfigInterface $scopeConfig
     * @param UrlInterface $url
     */
    public function __construct(
        CurrentNode $current,
        ScopeTree $trees,
        StoreManagerInterface $stores,
        ScopeConfigInterface $scopeConfig,
        UrlInterface $url
    ) {
        $this->current = $current;
        $this->trees = $trees;
        $this->stores = $stores;
        $this->scopeConfig = $scopeConfig;
        $this->url = $url;
    }

    /**
     * Adds Home and the nodes above, before the page adds itself.
     *
     * @param Page $subject
     * @param LayoutInterface $layout
     * @return null
     */
    public function beforeSetLayout(Page $subject, LayoutInterface $layout)
    {
        $breadcrumbs = $layout->getBlock('breadcrumbs');
        $show = $this->scopeConfig->isSetFlag('web/default/show_cms_breadcrumbs', ScopeInterface::SCOPE_STORE);
        $current = $this->current->get();
        if (!$breadcrumbs) {
            return null;
        }

        if (!$show) {
            return null;
        }

        if ($current === null) {
            return null;
        }

        $breadcrumbs->addCrumb('home', [
            'label' => __('Home'),
            'title' => __('Go to Home Page'),
            'link' => $this->stores->getStore()->getBaseUrl(),
        ]);
        $tree = $this->trees->forStore((int) $this->stores->getStore()->getId());
        foreach ($current->getAncestorIds() as $id) {
            if (!isset($tree[$id])) {
                continue;
            }

            $breadcrumbs->addCrumb('cms_node_' . $id, [
                'label' => $tree[$id]->getTitle(),
                'title' => $tree[$id]->getTitle(),
                'link' => $this->url->getUrl('', ['_direct' => $tree[$id]->requestUrl]),
            ]);
        }

        return null;
    }
}
