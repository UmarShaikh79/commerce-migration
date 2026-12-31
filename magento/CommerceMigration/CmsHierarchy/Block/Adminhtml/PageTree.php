<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Block\Adminhtml;

use CommerceMigration\CmsHierarchy\Data\Node;
use CommerceMigration\CmsHierarchy\Model\Config;
use CommerceMigration\CmsHierarchy\Model\ResourceModel\Nodes;
use CommerceMigration\CmsHierarchy\Model\ScopeNames;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Cms\Model\PageFactory;

/**
 * The tree settings on the CMS page form.
 */
class PageTree extends Template
{
    /** @var Nodes */
    private Nodes $nodes;

    /** @var ScopeNames */
    private ScopeNames $names;

    /** @var Config */
    private Config $config;

    /** @var PageFactory */
    private PageFactory $pages;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Nodes $nodes
     * @param ScopeNames $names
     * @param Config $config
     * @param PageFactory $pages
     * @param array<mixed> $data
     */
    public function __construct(
        Context $context,
        Nodes $nodes,
        ScopeNames $names,
        Config $config,
        PageFactory $pages,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->nodes = $nodes;
        $this->names = $names;
        $this->config = $config;
        $this->pages = $pages;
    }

    /**
     * Whether the page is open by its own address. A new page is.
     *
     * @return bool
     */
    public function isRoot(): bool
    {
        $pageId = (int) $this->getRequest()->getParam('page_id');
        if ($pageId === 0) {
            return true;
        }

        $page = $this->pages->create()->load($pageId);

        return (bool) ($page->getData('website_root') ?? true);
    }

    /**
     * Every node the page can be put under, with whether it is.
     *
     * @return array<int, array{id: int, label: string, checked: bool, sort: int}>
     */
    public function getChoices(): array
    {
        $pageId = (int) $this->getRequest()->getParam('page_id');
        $placed = [];
        foreach ($pageId ? $this->nodes->nodesOfPage($pageId) : [] as $node) {
            $placed[(int) $node->parentId] = $node->sortOrder;
        }

        $choices = [];
        foreach ($this->nodes->all() as $node) {
            if ($pageId) {
                if ($node->pageId === $pageId) {
                    continue;
                }
            }

            $choices[] = [
                'id' => $node->id,
                'label' => $this->label($node),
                'checked' => isset($placed[$node->id]),
                'sort' => $placed[$node->id] ?? 0,
            ];
        }

        return $choices;
    }

    /**
     * The ticked nodes as the form sends them: node id => sort order.
     *
     * @param array<int,array{id:int,label:string,checked:bool,sort:int}> $choices
     * @return string
     */
    public function getChosenJson(array $choices): string
    {
        $chosen = array_column(array_filter($choices, static fn (array $one): bool => $one['checked']), 'sort', 'id');

        return (string) json_encode((object) $chosen);
    }

    /**
     * Only when the page tree is switched on.
     *
     * @return string
     */
    protected function _toHtml()
    {
        return $this->config->isEnabled() ? parent::_toHtml() : '';
    }

    /**
     * Where a node is, and what it is called.
     *
     * @param Node $node
     * @return string
     */
    private function label(Node $node): string
    {
        return sprintf(
            '%s: %s%s',
            $this->names->name($node->scope, $node->scopeId),
            str_repeat('— ', max(0, $node->level - 1)),
            $node->getTitle()
        );
    }
}
