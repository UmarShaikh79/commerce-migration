<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Block;

use CommerceMigration\CmsHierarchy\Data\Node;
use CommerceMigration\CmsHierarchy\Model\Config;
use CommerceMigration\CmsHierarchy\Service\CurrentNode;
use CommerceMigration\CmsHierarchy\Service\ScopeTree;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 * What the blocks beside a page of the tree share.
 */
class TreeBlock extends Template
{
    /** @var Config */
    protected Config $config;

    /** @var CurrentNode */
    protected CurrentNode $current;

    /** @var ScopeTree */
    protected ScopeTree $trees;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Config $config
     * @param CurrentNode $current
     * @param ScopeTree $trees
     * @param array<mixed> $data
     */
    public function __construct(
        Context $context,
        Config $config,
        CurrentNode $current,
        ScopeTree $trees,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->config = $config;
        $this->current = $current;
        $this->trees = $trees;
    }

    /**
     * The storefront address of a node.
     *
     * @param Node $node
     * @return string
     */
    public function getNodeUrl(Node $node): string
    {
        return $this->getUrl('', ['_direct' => $node->requestUrl]);
    }

    /**
     * The tree of the current store view.
     *
     * @return array<int, Node>
     */
    protected function getTree(): array
    {
        return $this->trees->forStore((int) $this->_storeManager->getStore()->getId());
    }
}
