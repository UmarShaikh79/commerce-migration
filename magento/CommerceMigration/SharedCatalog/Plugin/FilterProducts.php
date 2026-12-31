<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Plugin;

use CommerceMigration\SharedCatalog\Service\AccessService;
use Magento\Catalog\Model\ResourceModel\Product\Collection;

/**
 * Product lists hold the catalog's products only, and count them the same way.
 */
class FilterProducts
{
    /** @var AccessService */
    private AccessService $access;

    /**
     * Constructor.
     *
     * @param AccessService $access
     */
    public function __construct(
        AccessService $access
    ) {
        $this->access = $access;
    }

    /**
     * Runs before load().
     *
     * @param Collection $subject
     * @param bool $printQuery
     * @param bool $logQuery
     * @return null
     */
    public function beforeLoad(Collection $subject, $printQuery = false, $logQuery = false)
    {
        if (!$subject->isLoaded()) {
            $this->limit($subject);
        }

        return null;
    }

    /**
     * Runs before getSelectCountSql().
     *
     * @param Collection $subject
     * @return null
     */
    public function beforeGetSelectCountSql(Collection $subject)
    {
        $this->limit($subject);

        return null;
    }

    /**
     * Limit the filter products.
     *
     * @param Collection $collection
     * @return void
     */
    private function limit(Collection $collection): void
    {
        if ($collection->getFlag('commerce_access_sharedcatalog')) {
            return;
        }
        $collection->setFlag('commerce_access_sharedcatalog', true);
        $this->access->filter($collection);
    }
}
