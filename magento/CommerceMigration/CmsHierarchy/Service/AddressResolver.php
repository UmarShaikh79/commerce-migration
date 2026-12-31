<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Service;

use CommerceMigration\CmsHierarchy\Data\Address;
use CommerceMigration\CmsHierarchy\Data\Node;
use CommerceMigration\CmsHierarchy\Model\ResourceModel\Nodes;

/**
 * Reads an address of the storefront: a node opens its page, a folder leads to what is first below it.
 */
class AddressResolver
{
    /** @var Nodes */
    private Nodes $nodes;

    /** @var ScopeTree */
    private ScopeTree $trees;

    /**
     * Constructor.
     *
     * @param Nodes $nodes
     * @param ScopeTree $trees
     */
    public function __construct(Nodes $nodes, ScopeTree $trees)
    {
        $this->nodes = $nodes;
        $this->trees = $trees;
    }

    /**
     * What to do with the address.
     *
     * @param string $identifier
     * @param int $storeId
     * @return Address
     */
    public function resolve(string $identifier, int $storeId): Address
    {
        $tree = $this->trees->forStore($storeId);
        $node = $this->byUrl($tree, $identifier);
        $treeOnly = $this->nodes->isTreeOnlyPage($identifier, $storeId);
        if ($node === null) {
            return $treeOnly ? $this->moved($tree, $identifier) : new Address(Address::PASS);
        }

        $nothing = new Address($treeOnly ? Address::HIDE : Address::PASS);
        if ($node->pageId === null) {
            $child = $this->firstChild($tree, $node->id);

            return $child === null ? $nothing : new Address(Address::REDIRECT, $child->requestUrl);
        }

        if (!$node->pageActive) {
            return $nothing;
        }

        return new Address(Address::OPEN, (string) $node->pageIdentifier);
    }

    /**
     * A page that lives only in the tree, asked for by its own address.
     *
     * @param array<int,Node> $tree
     * @param string $identifier
     * @return Address
     */
    private function moved(array $tree, string $identifier): Address
    {
        foreach ($tree as $node) {
            if ($node->pageIdentifier === $identifier) {
                return new Address(Address::REDIRECT, $node->requestUrl);
            }
        }

        return new Address(Address::HIDE);
    }

    /**
     * The node with the address.
     *
     * @param array<int,Node> $tree
     * @param string $url
     * @return Node|null
     */
    private function byUrl(array $tree, string $url): ?Node
    {
        foreach ($tree as $node) {
            if ($node->requestUrl === $url) {
                return $node;
            }
        }

        return null;
    }

    /**
     * The first node below, by sort order.
     *
     * @param array<int,Node> $tree
     * @param int $parentId
     * @return Node|null
     */
    private function firstChild(array $tree, int $parentId): ?Node
    {
        $first = null;
        foreach ($tree as $node) {
            if ($node->parentId !== $parentId) {
                continue;
            }

            if ($this->comesBefore($node, $first)) {
                $first = $node;
            }
        }

        return $first;
    }

    /**
     * Is the node ahead of the best one so far.
     *
     * @param Node $node
     * @param Node|null $first
     * @return bool
     */
    private function comesBefore(Node $node, ?Node $first): bool
    {
        if ($first === null) {
            return true;
        }

        return $node->sortOrder < $first->sortOrder;
    }
}
