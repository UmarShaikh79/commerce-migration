<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Plugin;

use CommerceMigration\SharedCatalog\Model\ResourceModel\Catalog;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\Exception\CouldNotDeleteException;

/**
 * The customer group of a shared catalog stays as long as the catalog does.
 */
class KeepGroup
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

    /**
     * Runs before deleteById().
     *
     * @param GroupRepositoryInterface $subject
     * @param int $id
     * @return null
     * @throws CouldNotDeleteException
     */
    public function beforeDeleteById(GroupRepositoryInterface $subject, $id)
    {
        if ($this->catalogs->ofGroup((int) $id) !== []) {
            throw new CouldNotDeleteException(__(
                'A shared catalog is linked to this customer group. '
                . 'You must delete the shared catalog before you can delete this customer group.'
            ));
        }

        return null;
    }
}
