<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Block\Adminhtml;

use CommerceMigration\CmsHierarchy\Data\Node;
use CommerceMigration\CmsHierarchy\Data\Scope;
use CommerceMigration\CmsHierarchy\Mapper\ScopeMapper;
use CommerceMigration\CmsHierarchy\Model\Config;
use CommerceMigration\CmsHierarchy\Model\ResourceModel\Nodes;
use CommerceMigration\CmsHierarchy\Model\ScopeNames;
use CommerceMigration\CmsHierarchy\Model\Source\MenuLayout;
use CommerceMigration\CmsHierarchy\Service\ScopeTree;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;

/**
 * Everything the tree editor shows for the chosen place.
 */
class Editor extends Template
{
    /** @var Nodes */
    private Nodes $nodes;

    /** @var ScopeTree */
    private ScopeTree $trees;

    /** @var ScopeNames */
    private ScopeNames $names;

    /** @var ScopeMapper */
    private ScopeMapper $scopes;

    /** @var Config */
    private Config $config;

    /** @var MenuLayout */
    private MenuLayout $layouts;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Nodes $nodes
     * @param ScopeTree $trees
     * @param ScopeNames $names
     * @param ScopeMapper $scopes
     * @param Config $config
     * @param MenuLayout $layouts
     * @param array<mixed> $data
     */
    public function __construct(
        Context $context,
        Nodes $nodes,
        ScopeTree $trees,
        ScopeNames $names,
        ScopeMapper $scopes,
        Config $config,
        MenuLayout $layouts,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->nodes = $nodes;
        $this->trees = $trees;
        $this->names = $names;
        $this->scopes = $scopes;
        $this->config = $config;
        $this->layouts = $layouts;
    }

    /**
     * The place being edited.
     *
     * @return Scope
     */
    public function getScope(): Scope
    {
        $type = (string) $this->getRequest()->getParam('scope');

        return $this->scopes->map($type . ':' . (int) $this->getRequest()->getParam('id'));
    }

    /**
     * The key of the place being edited.
     *
     * @return string
     */
    public function getScopeKey(): string
    {
        $scope = $this->getScope();

        return $scope->type . ':' . $scope->id;
    }

    /**
     * Every place.
     *
     * @return array<string, string>
     */
    public function getScopes(): array
    {
        return $this->names->options();
    }

    /**
     * Whether the place shows its parent's tree for now.
     *
     * @return bool
     */
    public function isInherited(): bool
    {
        $scope = $this->getScope();

        return !$scope->isDefault() && !$this->nodes->hasOwnTree($scope);
    }

    /**
     * What the editor's script needs.
     *
     * @return array<string, mixed>
     */
    public function getEditorData(): array
    {
        $nodes = [];
        foreach ($this->nodes->tree($this->trees->effective($this->getScope())) as $node) {
            $nodes[] = $this->row($node);
        }

        $pages = [];
        foreach ($this->nodes->pages() as $id => $page) {
            $pages[] = ['id' => (int) $id, 'title' => $page['title'], 'identifier' => $page['identifier']];
        }

        return [
            'nodes' => $nodes,
            'pages' => $pages,
            'withMeta' => $this->config->isMetadataEnabled(),
            'layouts' => $this->layouts->toOptionArray(),
            'defaultLayout' => $this->config->getDefaultMenuLayout(),
        ];
    }

    /**
     * A node as the script keeps it.
     *
     * @param Node $node
     * @return array<string, mixed>
     */
    private function row(Node $node): array
    {
        $settings = array_filter($node->meta, static fn ($value): bool => $value !== null);
        $marks = [0 => '', 1 => 'chapter', 2 => 'section', 3 => 'both'];
        $mark = $node->getSetting('meta_chapter') + 2 * $node->getSetting('meta_section');
        $settings['meta_chapter_section'] = $marks[$mark];

        return [
            'id' => (string) $node->id,
            'parent' => (string) $node->parentId,
            'page_id' => (int) $node->pageId,
            'label' => (string) $node->label,
            'identifier' => (string) $node->identifier,
            'sort_order' => $node->sortOrder,
            'url' => $node->requestUrl,
            'settings' => $settings,
        ];
    }
}
