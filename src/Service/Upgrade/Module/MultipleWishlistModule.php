<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade\Module;

use CommerceMigration\ResourceModel\Convert\ConvertDatabase;

/**
 * commerce.wishlist.multiple: customers with several wish lists keep them all.
 */
class MultipleWishlistModule implements CompatibilityModuleInterface
{
    /**
     * @return string
     */
    public function path(): string
    {
        return 'CommerceMigration/MultipleWishlist';
    }

    /**
     * @param ConvertDatabase $database
     * @return string
     */
    public function reason(ConvertDatabase $database): string
    {
        $customers = $database->customersWithSeveralWishlists();

        if ($customers > 0) {
            return $customers . ' customers with several wish lists';
        }

        return $database->isSwitchedOn('wishlist/general/multiple_enabled') ? 'multiple wish lists switched on' : '';
    }
}
