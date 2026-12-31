<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Service;

use CommerceMigration\CmsHierarchy\Data\Scope;
use CommerceMigration\CmsHierarchy\Mapper\DraftMapper;
use CommerceMigration\CmsHierarchy\Model\Config;
use CommerceMigration\CmsHierarchy\Model\ResourceModel\Nodes;

/**
 * Saves the tree of one place as the admin arranged it.
 */
class TreeSaver
{
    /** @var Nodes */
    private Nodes $nodes;

    /** @var DraftMapper */
    private DraftMapper $mapper;

    /** @var TreeValidator */
    private TreeValidator $validator;

    /** @var Config */
    private Config $config;

    /** @var TreeCache */
    private TreeCache $cache;

    /**
     * Constructor.
     *
     * @param Nodes $nodes
     * @param DraftMapper $mapper
     * @param TreeValidator $validator
     * @param Config $config
     * @param TreeCache $cache
     */
    public function __construct(
        Nodes $nodes,
        DraftMapper $mapper,
        TreeValidator $validator,
        Config $config,
        TreeCache $cache
    ) {
        $this->nodes = $nodes;
        $this->mapper = $mapper;
        $this->validator = $validator;
        $this->config = $config;
        $this->cache = $cache;
    }

    /**
     * Stores the nodes and removes the ones taken out. Ids that the place does not have yet become new nodes.
     *
     * @param Scope $scope
     * @param array<int,array<string,mixed>> $rows
     * @param int[] $removed
     * @return void
     */
    public function save(Scope $scope, array $rows, array $removed): void
    {
        $withMeta = $this->config->isMetadataEnabled();
        $drafts = array_map(fn (array $row) => $this->mapper->map($row, $withMeta), array_values($rows));
        $arranged = $this->validator->arrange($drafts, $this->nodes->pages());

        $this->nodes->transaction(function () use ($scope, $arranged, $removed) {
            $this->write($scope, $arranged, $removed);
        });
        $this->cache->clean();
    }

    /**
     * Writes an arranged tree.
     *
     * @param Scope $scope
     * @param array<int,array{draft:\CommerceMigration\CmsHierarchy\Data\Draft,level:int,url:string}> $arranged
     * @param int[] $removed
     * @return void
     */
    private function write(Scope $scope, array $arranged, array $removed): void
    {
        $existing = $this->nodes->tree($scope);
        $removed = array_values(array_intersect(array_map('intval', $removed), array_keys($existing)));
        $submitted = array_map(static fn (array $item): int => (int) $item['draft']->key, $arranged);
        $this->nodes->releaseAddresses(array_merge($removed, array_intersect($submitted, array_keys($existing))));

        $ids = [];
        $paths = [];
        foreach ($arranged as $item) {
            $draft = $item['draft'];
            $parentId = $ids[$draft->parentKey] ?? null;
            $row = [
                'parent_node_id' => $parentId,
                'page_id' => $draft->pageId,
                'identifier' => $draft->pageId === null ? $draft->identifier : null,
                'label' => $draft->pageId === null ? $draft->label : null,
                'level' => $item['level'],
                'sort_order' => $draft->sortOrder,
                'request_url' => $item['url'],
                'scope' => $scope->type,
                'scope_id' => $scope->id,
            ];

            $id = isset($existing[(int) $draft->key]) ? (int) $draft->key : $this->nodes->insert($row);
            $ids[$draft->key] = $id;
            $paths[$id] = $parentId === null ? (string) $id : $paths[$parentId] . '/' . $id;
            $this->nodes->update($id, $row + ['xpath' => $paths[$id]]);
            $this->nodes->saveSettings($id, $draft->settings);
        }

        $this->nodes->delete(array_values(array_diff($removed, $ids)));
        $this->nodes->markOwnTree($scope);
    }
}
