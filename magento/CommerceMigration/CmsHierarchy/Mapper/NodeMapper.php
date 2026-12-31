<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Mapper;

use CommerceMigration\CmsHierarchy\Data\Node;

/**
 * Turns a stored row into a node.
 */
class NodeMapper
{
    public const SETTINGS = [
        'meta_first_last', 'meta_next_previous', 'meta_chapter', 'meta_section', 'meta_cs_enabled',
        'pager_visibility', 'pager_frame', 'pager_jump', 'menu_visibility', 'menu_layout', 'menu_brief',
        'menu_excluded', 'menu_levels_down', 'menu_ordered', 'menu_list_type', 'top_menu_visibility',
        'top_menu_excluded',
    ];

    /**
     * Maps one row of the tree query.
     *
     * @param array<string,mixed> $row
     * @return Node
     */
    public function map(array $row): Node
    {
        $node = new Node();
        $node->id = (int) $row['node_id'];
        $node->parentId = $this->number($row['parent_node_id'] ?? null);
        $node->pageId = $this->number($row['page_id'] ?? null);
        $node->identifier = $this->text($row['identifier'] ?? null);
        $node->label = $this->text($row['label'] ?? null);
        $node->level = (int) $row['level'];
        $node->sortOrder = (int) $row['sort_order'];
        $node->requestUrl = (string) ($row['request_url'] ?? '');
        $node->xpath = (string) ($row['xpath'] ?? '');
        $node->scope = (string) $row['scope'];
        $node->scopeId = (int) $row['scope_id'];
        $node->pageTitle = $this->text($row['page_title'] ?? null);
        $node->pageIdentifier = $this->text($row['page_identifier'] ?? null);
        $node->pageActive = (bool) ($row['page_active'] ?? false);
        $node->meta = array_intersect_key($row, array_flip(self::SETTINGS));

        return $node;
    }

    /**
     * A stored number that may be empty.
     *
     * @param mixed $value
     * @return int|null
     */
    private function number($value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }

    /**
     * A stored text that may be empty.
     *
     * @param mixed $value
     * @return string|null
     */
    private function text($value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
