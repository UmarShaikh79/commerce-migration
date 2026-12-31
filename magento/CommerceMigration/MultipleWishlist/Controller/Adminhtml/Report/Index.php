<?php
/**
 * @package CommerceMigration_MultipleWishlist
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\MultipleWishlist\Controller\Adminhtml\Report;

use CommerceMigration\MultipleWishlist\Block\Adminhtml\Report\Grid;
use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * The wish list report.
 */
class Index extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_MultipleWishlist::report';

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->setActiveMenu('CommerceMigration_MultipleWishlist::report');
        $page->getConfig()->getTitle()->prepend(__('Wish Lists'));
        $page->addContent($page->getLayout()->createBlock(Grid::class));

        return $page;
    }
}
