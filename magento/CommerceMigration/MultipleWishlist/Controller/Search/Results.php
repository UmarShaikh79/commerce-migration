<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Controller\Search;

use CommerceMigration\MultipleWishlist\Controller\AbstractSearchAction;
use Magento\Framework\App\Action\HttpGetActionInterface;

/**
 * The public lists that match.
 */
class Results extends AbstractSearchAction implements HttpGetActionInterface
{
    /**
     * @inheritdoc
     */
    public function execute()
    {
        return $this->page((string) __('Search Results'));
    }
}
