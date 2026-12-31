<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Controller\Search;

use CommerceMigration\MultipleWishlist\Controller\AbstractSearchAction;
use CommerceMigration\MultipleWishlist\Model\Config;
use CommerceMigration\MultipleWishlist\Service\SearchService;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Exception\NotFoundException;

/**
 * One public list. A private one does not exist here.
 */
class View extends AbstractSearchAction implements HttpGetActionInterface
{
    private SearchService $search;

    public function __construct(Context $context, Config $config, SearchService $search)
    {
        parent::__construct($context, $config);
        $this->search = $search;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $list = $this->search->publicList((int) $this->getRequest()->getParam('wishlist_id'));
        if ($list === []) {
            throw new NotFoundException(__('Page not found.'));
        }

        return $this->page((string) ($list['name'] ?: __('Wish List')));
    }
}
