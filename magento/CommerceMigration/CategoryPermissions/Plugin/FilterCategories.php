<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Plugin;

use CommerceMigration\CategoryPermissions\Service\AccessService;
use Magento\Catalog\Model\ResourceModel\Category\Collection;

/**
 * Takes hidden categories out of menus.
 */
class FilterCategories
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
     * Add the condition once.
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

        if ($subject->getFlag('commerce_access_categories')) {
            return null;
        }

        $subject->setFlag('commerce_access_categories', true);
        $hidden = $this->access->hiddenCategoryIds();
        if ($hidden !== []) {
            $subject->getSelect()->where('e.entity_id NOT IN (?)', $hidden);
        }

        return null;
    }
}
