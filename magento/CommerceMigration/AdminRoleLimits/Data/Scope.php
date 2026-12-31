<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\Data;

/**
 * What an admin may see. A limited admin with nothing listed sees nothing.
 */
class Scope
{
    /** @var bool */
    private bool $limited;

    /** @var int[] */
    private array $websiteIds;

    /** @var int[] */
    private array $storeIds;

    /**
     * Constructor.
     *
     * @param bool $limited
     * @param int[] $websiteIds
     * @param int[] $storeIds
     */
    public function __construct(bool $limited = false, array $websiteIds = [], array $storeIds = [])
    {
        $this->limited = $limited;
        $this->websiteIds = $websiteIds;
        $this->storeIds = $storeIds;
    }

    /**
     * Whether the admin is held to some websites.
     *
     * @return bool
     */
    public function isLimited(): bool
    {
        return $this->limited;
    }

    /**
     * The websites of a limited admin.
     *
     * @return int[]
     */
    public function getWebsiteIds(): array
    {
        return $this->websiteIds;
    }

    /**
     * The store views of a limited admin.
     *
     * @return int[]
     */
    public function getStoreIds(): array
    {
        return $this->storeIds;
    }

    /**
     * Whether a store view is within reach.
     *
     * @param int $storeId
     * @return bool
     */
    public function hasStore(int $storeId): bool
    {
        return !$this->limited || in_array($storeId, $this->storeIds, true);
    }

    /**
     * Whether a website is within reach.
     *
     * @param int $websiteId
     * @return bool
     */
    public function hasWebsite(int $websiteId): bool
    {
        return !$this->limited || in_array($websiteId, $this->websiteIds, true);
    }
}
