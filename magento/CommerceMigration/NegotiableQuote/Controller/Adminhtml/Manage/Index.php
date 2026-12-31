<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Controller\Adminhtml\Manage;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * The list of quotes.
 */
class Index extends Action implements HttpGetActionInterface, HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_NegotiableQuote::view_quotes';

    /**
     * Handle the request.
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->setActiveMenu('Magento_NegotiableQuote::view_quotes');
        $page->getConfig()->getTitle()->prepend(__('Negotiable Quotes'));
        if ($this->getRequest()->getParam('isAjax')) {
            $grid = $page->getLayout()->getBlock('commerce.quoteadmin.grid');

            return $this->resultFactory->create(ResultFactory::TYPE_RAW)->setContents($grid->toHtml());
        }

        return $page;
    }
}
