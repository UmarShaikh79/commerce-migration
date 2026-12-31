<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model;

/**
 * The things a company role can allow.
 */
class ResourcePool
{
    /** @var array<string, string> */
    private array $resources;

    /**
     * Constructor.
     *
     * @param string[] $resources Name => resource id.
     */
    public function __construct(array $resources = [])
    {
        $this->resources = $resources;
    }

    /**
     * Has.
     *
     * @param string $resourceId
     * @return bool
     */
    public function has(string $resourceId): bool
    {
        return in_array($resourceId, $this->resources, true);
    }

    /**
     * All the resource pool.
     *
     * @return string[]
     */
    public function all(): array
    {
        return array_values($this->resources);
    }
}
