<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Service;

use CommerceMigration\CmsHierarchy\Data\Node;
use CommerceMigration\CmsHierarchy\Model\Config;
use Magento\Framework\App\RequestInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The node the visitor is on. A page opened by its own address counts as its first place in the tree.
 */
class CurrentNode
{
    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var ScopeTree */
    private ScopeTree $trees;

    /** @var Config */
    private Config $config;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /**
     * Constructor.
     *
     * @param RequestInterface $request
     * @param ScopeTree $trees
     * @param Config $config
     * @param StoreManagerInterface $stores
     */
    public function __construct(
        RequestInterface $request,
        ScopeTree $trees,
        Config $config,
        StoreManagerInterface $stores
    ) {
        $this->request = $request;
        $this->trees = $trees;
        $this->config = $config;
        $this->stores = $stores;
    }

    /**
     * The node, or null when the request shows no page of the tree.
     *
     * @return Node|null
     */
    public function get(): ?Node
    {
        $pageId = (int) $this->request->getParam('page_id');
        if ($pageId === 0) {
            return null;
        }

        if (!$this->config->isEnabled()) {
            return null;
        }

        $path = trim((string) $this->request->getPathInfo(), '/');
        $first = null;
        foreach ($this->trees->forStore((int) $this->stores->getStore()->getId()) as $node) {
            if ($node->pageId !== $pageId) {
                continue;
            }

            if (!$node->pageActive) {
                continue;
            }

            if ($node->requestUrl === $path) {
                return $node;
            }

            $first ??= $node;
        }

        return $first;
    }
}
