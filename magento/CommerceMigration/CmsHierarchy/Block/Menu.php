<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Block;

use CommerceMigration\CmsHierarchy\Data\Menu as MenuData;
use CommerceMigration\CmsHierarchy\Data\Node;
use CommerceMigration\CmsHierarchy\Model\Config;
use CommerceMigration\CmsHierarchy\Service\CurrentNode;
use CommerceMigration\CmsHierarchy\Service\MenuBuilder;
use CommerceMigration\CmsHierarchy\Service\ScopeTree;
use Magento\Framework\View\Element\Template\Context;
use Magento\Framework\View\Page\Config as PageConfig;

/**
 * The navigation menu beside a page. Shows in the one column the tree asks for.
 */
class Menu extends TreeBlock
{
    /** @var MenuBuilder */
    private MenuBuilder $builder;

    /** @var PageConfig */
    private PageConfig $page;

    /** @var MenuData|null */
    private ?MenuData $menu = null;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Config $config
     * @param CurrentNode $current
     * @param ScopeTree $trees
     * @param MenuBuilder $builder
     * @param PageConfig $page
     * @param array<mixed> $data
     */
    public function __construct(
        Context $context,
        Config $config,
        CurrentNode $current,
        ScopeTree $trees,
        MenuBuilder $builder,
        PageConfig $page,
        array $data = []
    ) {
        parent::__construct($context, $config, $current, $trees, $data);
        $this->builder = $builder;
        $this->page = $page;
    }

    /**
     * The menu, once it is known to belong here.
     *
     * @return MenuData|null
     */
    public function getMenu(): ?MenuData
    {
        return $this->menu;
    }

    /**
     * Ids of the current node.
     *
     * @return int
     */
    public function getCurrentId(): int
    {
        $current = $this->current->get();

        return $current === null ? 0 : $current->id;
    }

    /**
     * One level of the menu with everything below it.
     *
     * @param int $parentId
     * @return string
     */
    public function renderLevel(int $parentId = 0): string
    {
        $items = $this->menu === null ? [] : ($this->menu->items[$parentId] ?? []);
        if ($items === []) {
            return '';
        }

        $tag = $this->menu->ordered ? 'ol' : 'ul';
        $class = 'cms-menu' . ($this->menu->listType === '' ? '' : ' type-' . $this->menu->listType);
        $html = '<' . $tag . ($parentId === 0 ? ' class="' . $this->_escaper->escapeHtml($class) . '"' : '') . '>';
        foreach ($items as $node) {
            $html .= $this->renderItem($node);
        }

        return $html . '</' . $tag . '>';
    }

    /**
     * Prints nothing unless the current tree wants its menu in this place and there is more than one node.
     *
     * @return string
     */
    protected function _toHtml()
    {
        $current = $this->current->get();
        if ($current === null) {
            return '';
        }

        if (!$this->isMyPlace($current)) {
            return '';
        }

        $this->menu = $this->builder->build($current, $this->getTree());
        if ($this->menu === null) {
            return '';
        }

        if ($this->menu->count() <= 1) {
            return '';
        }

        return parent::_toHtml();
    }

    /**
     * Whether the layout chosen for the tree is this block's, and the page has that column.
     *
     * @param Node $current
     * @return bool
     */
    private function isMyPlace(Node $current): bool
    {
        $tree = $this->getTree();
        $root = $tree[$current->getPathIds()[0] ?? 0] ?? null;
        $layout = $root === null ? '' : (string) ($root->meta['menu_layout'] ?? '');
        $layout = $layout === '' ? $this->config->getDefaultMenuLayout() : $layout;
        if ($layout !== (string) $this->getData('menu_layout')) {
            return false;
        }

        $pages = Config::MENU_LAYOUTS[$layout]['pages'] ?? [];

        return $pages === [] || in_array($this->page->getPageLayout(), $pages, true);
    }

    /**
     * One entry: the current page as text, the others as links.
     *
     * @param Node $node
     * @return string
     */
    private function renderItem(Node $node): string
    {
        $title = $this->_escaper->escapeHtml($node->getTitle());
        $entry = $node->id === $this->getCurrentId()
            ? '<strong>' . $title . '</strong>'
            : '<a href="' . $this->_escaper->escapeUrl($this->getNodeUrl($node)) . '"><span>' . $title . '</span></a>';
        $children = $this->renderLevel($node->id);

        return '<li' . ($children === '' ? '' : ' class="parent"') . '>' . $entry . $children . '</li>';
    }
}
