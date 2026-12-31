<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Data;

/**
 * What an address of the tree leads to.
 */
class Address
{
    public const PASS = 'pass';

    public const OPEN = 'open';

    public const REDIRECT = 'redirect';

    public const HIDE = 'hide';

    /** @var string */
    public string $action;

    /** @var string */
    public string $target;

    /**
     * Constructor.
     *
     * @param string $action
     * @param string $target The page to open, or the address to send the visitor to.
     */
    public function __construct(string $action, string $target = '')
    {
        $this->action = $action;
        $this->target = $target;
    }
}
