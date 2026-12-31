<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Service;

use CommerceMigration\SharedCatalog\Exception\CatalogException;
use CommerceMigration\SharedCatalog\Model\ResourceModel\Catalog;

/**
 * Reads catalogs and says which customer groups each one serves.
 */
class CatalogFinder
{
    /** @var Catalog */
    private Catalog $catalogs;

    /**
     * Constructor.
     *
     * @param Catalog $catalogs
     */
    public function __construct(
        Catalog $catalogs
    ) {
        $this->catalogs = $catalogs;
    }

    /** Customers who are not signed in. They see what the public catalog holds. */
    public const GUESTS = 0;

    /**
     * Get the catalog finder.
     *
     * @param int $catalogId
     * @return array<string, mixed>
     * @throws CatalogException
     */
    public function get(int $catalogId): array
    {
        $catalog = $this->catalogs->find($catalogId);
        if ($catalog === []) {
            throw new CatalogException(__('The shared catalog was not found.'));
        }

        return $catalog;
    }

    /**
     * The catalog's own group, and the guests for the public catalog.
     *
     * @param array<string,mixed> $catalog
     * @return int[]
     */
    public function groups(array $catalog): array
    {
        $groups = [(int) $catalog['customer_group_id']];
        if ((int) $catalog['type'] === Catalog::TYPE_PUBLIC) {
            $groups[] = self::GUESTS;
        }

        return $groups;
    }

    /**
     * Every group that is limited to a catalog.
     *
     * @return int[]
     */
    public function limitedGroups(): array
    {
        $groups = $this->catalogs->groupIds();
        if ($this->catalogs->publicCatalog() !== []) {
            $groups[] = self::GUESTS;
        }

        return $groups;
    }
}
