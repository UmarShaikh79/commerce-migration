<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Data;

/**
 * One node of the tree, with its page and its settings.
 */
class Node
{
    /** @var int */
    public int $id;

    /** @var int|null */
    public ?int $parentId;

    /** @var int|null */
    public ?int $pageId;

    /** @var string|null */
    public ?string $identifier;

    /** @var string|null */
    public ?string $label;

    /** @var int */
    public int $level;

    /** @var int */
    public int $sortOrder;

    /** @var string */
    public string $requestUrl;

    /** @var string */
    public string $xpath;

    /** @var string */
    public string $scope;

    /** @var int */
    public int $scopeId;

    /** @var string|null */
    public ?string $pageTitle;

    /** @var string|null */
    public ?string $pageIdentifier;

    /** @var bool */
    public bool $pageActive;

    /** @var array<string, mixed> */
    public array $meta;

    /**
     * What the visitor reads: the node's own title, else the title of its page.
     *
     * @return string
     */
    public function getTitle(): string
    {
        return (string) ($this->label ?? $this->pageTitle);
    }

    /**
     * Ids from the top of the tree down to this node.
     *
     * @return int[]
     */
    public function getPathIds(): array
    {
        return array_values(array_filter(array_map('intval', explode('/', $this->xpath))));
    }

    /**
     * Ids above this node, the top first.
     *
     * @return int[]
     */
    public function getAncestorIds(): array
    {
        return array_slice($this->getPathIds(), 0, -1);
    }

    /**
     * A numeric setting, zero when not stored.
     *
     * @param string $name
     * @return int
     */
    public function getSetting(string $name): int
    {
        return (int) ($this->meta[$name] ?? 0);
    }

    /**
     * Whether a visitor may be sent here: a folder, or a page that is switched on.
     *
     * @return bool
     */
    public function isShown(): bool
    {
        return $this->pageId === null || $this->pageActive;
    }
}
