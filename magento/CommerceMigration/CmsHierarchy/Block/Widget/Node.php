<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Block\Widget;

use CommerceMigration\CmsHierarchy\Data\Node as TreeNode;
use CommerceMigration\CmsHierarchy\Model\Config;
use CommerceMigration\CmsHierarchy\Model\ResourceModel\Nodes;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Widget\Block\BlockInterface;

/**
 * The widget linking to a node of the tree.
 */
class Node extends Template implements BlockInterface
{
    /** @var Nodes */
    private Nodes $nodes;

    /** @var Config */
    private Config $config;

    /** @var TreeNode|null */
    private ?TreeNode $node = null;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Nodes $nodes
     * @param Config $config
     * @param array<mixed> $data
     */
    public function __construct(Context $context, Nodes $nodes, Config $config, array $data = [])
    {
        parent::__construct($context, $data);
        $this->nodes = $nodes;
        $this->config = $config;
    }

    /**
     * The link's text: the widget's own, else the node's title.
     *
     * @return string
     */
    public function getLabel(): string
    {
        return $this->param('anchor_text') ?: ($this->node === null ? '' : $this->node->getTitle());
    }

    /**
     * The link's tooltip: the widget's own, else the node's title.
     *
     * @return string
     */
    public function getTitle(): string
    {
        return $this->param('title') ?: ($this->node === null ? '' : $this->node->getTitle());
    }

    /**
     * Where the link leads.
     *
     * @return string
     */
    public function getHref(): string
    {
        return $this->node === null ? '' : $this->getUrl('', ['_direct' => $this->node->requestUrl]);
    }

    /**
     * Prints nothing when the node is gone.
     *
     * @return string
     */
    protected function _toHtml()
    {
        $nodeId = (int) $this->param('node_id');
        $this->node = $nodeId && $this->config->isEnabled() ? $this->nodes->find($nodeId) : null;

        return $this->node === null || !$this->node->isShown() ? '' : parent::_toHtml();
    }

    /**
     * A widget setting, per store view where one was given.
     *
     * @param string $name
     * @return string
     */
    private function param(string $name): string
    {
        $storeId = $this->_storeManager->getStore()->getId();
        foreach ([$name . '_' . $storeId, $name . '_0', $name] as $key) {
            if ($this->getData($key)) {
                return (string) $this->getData($key);
            }
        }

        return '';
    }
}
