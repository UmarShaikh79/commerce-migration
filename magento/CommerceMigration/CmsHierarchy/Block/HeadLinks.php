<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Block;

use CommerceMigration\CmsHierarchy\Model\Config;
use CommerceMigration\CmsHierarchy\Service\CurrentNode;
use CommerceMigration\CmsHierarchy\Service\HeadLinks as Links;
use CommerceMigration\CmsHierarchy\Service\ScopeTree;
use Magento\Framework\View\Element\Template\Context;

/**
 * Names the related pages of the tree in the head of a page.
 */
class HeadLinks extends TreeBlock
{
    /** @var Links */
    private Links $links;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Config $config
     * @param CurrentNode $current
     * @param ScopeTree $trees
     * @param Links $links
     * @param array<mixed> $data
     */
    public function __construct(
        Context $context,
        Config $config,
        CurrentNode $current,
        ScopeTree $trees,
        Links $links,
        array $data = []
    ) {
        parent::__construct($context, $config, $current, $trees, $data);
        $this->links = $links;
    }

    /**
     * One link element for each relation.
     *
     * @return string
     */
    protected function _toHtml()
    {
        $current = $this->current->get();
        if ($current === null) {
            return '';
        }

        if (!$this->config->isMetadataEnabled()) {
            return '';
        }

        $html = '';
        foreach ($this->links->links($current, $this->getTree()) as $relation => $path) {
            $html .= sprintf(
                '<link rel="%s" href="%s"/>' . "\n",
                $this->_escaper->escapeHtmlAttr($relation),
                $this->_escaper->escapeUrl($this->getUrl('', ['_direct' => $path]))
            );
        }

        return $html;
    }
}
