<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Controller\Adminhtml\Manage;

use CommerceMigration\NegotiableQuote\Service\SellerService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * One quote in the admin.
 */
class View extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_NegotiableQuote::view_quotes';

    /** @var SellerService */
    private SellerService $seller;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param SellerService $seller
     */
    public function __construct(
        Context $context,
        SellerService $seller
    ) {
        parent::__construct($context);
        $this->seller = $seller;
    }

    /**
     * Handle the request.
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        $quoteId = (int) $this->getRequest()->getParam('id');
        $this->seller->open($quoteId, (int) $this->_auth->getUser()->getId());
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->setActiveMenu('Magento_NegotiableQuote::view_quotes');
        $page->getConfig()->getTitle()->prepend(__('Quote #%1', $quoteId));

        return $page;
    }
}
