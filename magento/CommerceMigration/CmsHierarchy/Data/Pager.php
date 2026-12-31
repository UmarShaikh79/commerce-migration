<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Data;

use CommerceMigration\CmsHierarchy\Data\Node;

/**
 * The page links below a page: its neighbours in the tree.
 */
class Pager
{
    /** @var Node|null */
    public ?Node $previous = null;

    /** @var Node|null */
    public ?Node $next = null;

    /** @var Node|null */
    public ?Node $first = null;

    /** @var Node|null */
    public ?Node $last = null;

    /** @var int */
    public int $lastNumber = 0;

    /** @var Node|null */
    public ?Node $previousJump = null;

    /** @var Node|null */
    public ?Node $nextJump = null;

    /** @var array<int, Node> Page number => node, the frame around the current page. */
    public array $numbers = [];

    /** @var int */
    public int $currentId = 0;
}
