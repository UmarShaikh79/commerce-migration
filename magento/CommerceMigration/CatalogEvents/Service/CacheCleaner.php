<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Service;

use Magento\Framework\App\Cache\TypeListInterface;

/**
 * Pages that show a sale or its buy buttons must be built again when a sale changes.
 */
class CacheCleaner
{
    /** @var TypeListInterface */
    private TypeListInterface $cacheTypes;

    /**
     * Constructor.
     *
     * @param TypeListInterface $cacheTypes
     */
    public function __construct(TypeListInterface $cacheTypes)
    {
        $this->cacheTypes = $cacheTypes;
    }

    /**
     * Drops the cached blocks and pages.
     *
     * @return void
     */
    public function clean(): void
    {
        $this->cacheTypes->cleanType('block_html');
        $this->cacheTypes->cleanType('full_page');
    }
}
