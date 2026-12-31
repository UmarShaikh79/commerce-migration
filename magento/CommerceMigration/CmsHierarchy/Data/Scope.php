<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Data;

use CommerceMigration\CmsHierarchy\Model\Config;

/**
 * The place a tree belongs to: everywhere, one website or one store view.
 */
class Scope
{
    /** @var string */
    public string $type;

    /** @var int */
    public int $id;

    /**
     * Constructor.
     *
     * @param string $type
     * @param int $id
     */
    public function __construct(string $type = Config::SCOPE_DEFAULT, int $id = 0)
    {
        $known = [Config::SCOPE_WEBSITE, Config::SCOPE_STORE];
        $this->type = in_array($type, $known, true) && $id > 0 ? $type : Config::SCOPE_DEFAULT;
        $this->id = $this->type === Config::SCOPE_DEFAULT ? 0 : $id;
    }

    /**
     * Whether this is the tree used everywhere.
     *
     * @return bool
     */
    public function isDefault(): bool
    {
        return $this->type === Config::SCOPE_DEFAULT;
    }
}
