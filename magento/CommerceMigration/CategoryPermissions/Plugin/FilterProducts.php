<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Plugin;

use CommerceMigration\CategoryPermissions\Service\AccessService;
use Magento\Catalog\Model\ResourceModel\Product\Collection;

/**
 * Takes hidden products out of listings.
 */
class FilterProducts
{
    /** @var \CommerceMigration\CategoryPermissions\Service\AccessService */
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
     * Add the condition once, before the collection is read.
     *
     * @param Collection $subject
     * @param bool $printQuery
     * @param bool $logQuery
     * @return null
     */
    public function beforeLoad(Collection $subject, $printQuery = false, $logQuery = false)
    {
        if ($subject->isLoaded()) {
            return null;
        }

        if ($subject->getFlag('commerce_access_categorypermissions')) {
            return null;
        }

        $subject->setFlag('commerce_access_categorypermissions', true);
        $this->access->filter($subject, method_exists($subject, 'getLinkModel'));

        return null;
    }
}
