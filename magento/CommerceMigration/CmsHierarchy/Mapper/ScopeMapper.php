<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Mapper;

use CommerceMigration\CmsHierarchy\Data\Scope;

/**
 * Reads a place written as "type:id".
 */
class ScopeMapper
{
    /**
     * The place, the default one for anything unknown.
     *
     * @param string $key
     * @return Scope
     */
    public function map(string $key): Scope
    {
        [$type, $id] = array_pad(explode(':', $key, 2), 2, '0');

        return new Scope($type, (int) $id);
    }

    /**
     * Several places.
     *
     * @param mixed $keys
     * @return Scope[]
     */
    public function mapAll($keys): array
    {
        return array_map(fn (string $key): Scope => $this->map($key), array_values((array) $keys));
    }
}
